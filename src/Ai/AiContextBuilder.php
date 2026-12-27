<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

use ExtensionLens\Source\SourceIndex;
use JsonException;
use LogicException;

/** Builds deterministic, sanitized provider context exclusively from validated reports and scanner snapshots. */
final readonly class AiContextBuilder
{
    public function __construct(private AiContextLimits $limits = new AiContextLimits())
    {
    }

    /**
     * @param array<string, mixed> $report A serialized v5 report already checked by the report serializer.
     * @throws JsonException When the bounded context cannot be encoded as JSON.
     * @throws LogicException When a referenced source snapshot does not match its validated evidence digest.
     */
    public function build(array $report, ?SourceIndex $sourceIndex, AiContextMode $mode): AiContext
    {
        $facts = is_array($report['facts'] ?? null) ? $report['facts'] : [];
        $evidence = is_array($report['evidence'] ?? null) ? $report['evidence'] : [];
        $evidenceById = [];
        foreach ($evidence as $item) {
            if (is_array($item) && is_string($item['id'] ?? null)) {
                $evidenceById[$item['id']] = $item;
            }
        }
        $fileByPath = [];
        foreach ($sourceIndex === null ? [] : $sourceIndex->files as $file) {
            $fileByPath[$file->path] = $file;
        }

        $limitations = [];
        $facts = array_values(array_filter($facts, function (mixed $fact) use ($evidenceById, &$limitations): bool {
            if (!is_array($fact)
                || !is_string($fact['id'] ?? null)
                || !is_string($fact['evidence_id'] ?? null)
                || !isset($evidenceById[$fact['evidence_id']])) {
                return false;
            }
            $item = $evidenceById[$fact['evidence_id']];
            if (!is_string($item['path'] ?? null)) {
                return false;
            }
            if ($this->sensitivePath($item['path'])) {
                $limitations[] = 'Sensitive file category was excluded from AI context: ' . $item['path'];
                return false;
            }
            return true;
        }));
        $semantic = is_array($report['semantic'] ?? null) ? $report['semantic'] : [];
        $methodTargets = [];
        foreach (is_array($semantic['relationships'] ?? null) ? $semantic['relationships'] : [] as $relationship) {
            if (!is_array($relationship)) {
                continue;
            }
            foreach (['from', 'to'] as $side) {
                if (is_string($relationship[$side] ?? null) && str_contains($relationship[$side], '::')) {
                    $methodTargets[$relationship[$side]] = true;
                }
            }
        }
        foreach (is_array($semantic['capabilities'] ?? null) ? $semantic['capabilities'] : [] as $capability) {
            if (!is_array($capability)) {
                continue;
            }
            foreach (is_array($capability['related_components'] ?? null) ? $capability['related_components'] : [] as $component) {
                if (is_string($component) && str_contains($component, '::')) {
                    $methodTargets[$component] = true;
                }
            }
        }
        usort($facts, static function (array $left, array $right) use ($methodTargets): int {
            $methodRank = static function (array $fact) use ($methodTargets): int {
                $details = $fact['details'] ?? null;
                if ($details instanceof \stdClass) {
                    $details = (array) $details;
                }
                if (strtoupper((string) ($fact['kind'] ?? '')) !== 'METHOD' || !is_array($details)) {
                    return 2;
                }
                $owner = $details['owner'] ?? null;
                $name = $fact['name'] ?? null;
                return is_string($owner) && is_string($name) && isset($methodTargets[$owner . '::' . $name]) ? 0 : 2;
            };
            $rank = static fn (array $fact): int => match (strtoupper((string) ($fact['kind'] ?? ''))) {
                'ROUTE_DECLARATION', 'EVENT_SUBSCRIBER_IMPLEMENTATION', 'EVENT_SUBSCRIPTION_DECLARATION',
                'COMMAND_DECLARATION', 'SCHEDULED_TASK_DECLARATION', 'SCHEDULED_TASK_HANDLER_DECLARATION' => 0,
                'SERVICE_DECLARATION', 'SERVICE_TAG_DECLARATION', 'SYSTEM_CONFIG_KEY_ACCESS', 'MIGRATION_DECLARATION',
                'DAL_ENTITY_DEFINITION', 'DAL_ENTITY_EXTENSION', 'DAL_FIELD_DECLARATION', 'PLUGIN_LIFECYCLE_OVERRIDE' => 1,
                default => 2,
            };
            return ($methodRank($left) <=> $methodRank($right))
                ?: ($rank($left) <=> $rank($right))
                ?: strcmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''))
                ?: strcmp((string) ($left['id'] ?? ''), (string) ($right['id'] ?? ''));
        });

        $selectedFacts = [];
        $factContextBudget = (int) floor($this->limits->maxRequestBytes * ($mode === AiContextMode::SelectedSource ? 0.4 : 0.9));
        foreach ($facts as $fact) {
            if (count($selectedFacts) >= $this->limits->maxObservations) {
                $limitations[] = 'Fact context was truncated by the configured observation limit.';
                break;
            }
            $safeFact = $this->sanitize($fact);
            $candidate = [...$selectedFacts, $safeFact];
            if (strlen($this->encode(['facts' => $candidate])) > $factContextBudget) {
                $limitations[] = 'Fact context was truncated by the configured total request size limit.';
                break;
            }
            $selectedFacts[] = $safeFact;
        }
        $factIds = array_map(static fn (array $fact): string => $fact['id'], $selectedFacts);
        $factIdSet = array_fill_keys($factIds, true);
        $selectedSemantic = [];
        foreach (['capabilities', 'relationships'] as $group) {
            $records = array_values(array_filter($semantic[$group] ?? [], static fn (mixed $record): bool => is_array($record)
                && is_array($record['supporting_fact_ids'] ?? null)
                && $record['supporting_fact_ids'] !== []
                && count(array_filter($record['supporting_fact_ids'], static fn (mixed $id): bool => is_string($id) && isset($factIdSet[$id]))) === count($record['supporting_fact_ids'])));
            usort($records, static fn (array $a, array $b): int => strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? '')));
            $selectedSemantic[$group] = array_slice(array_map(fn (array $record): array => $this->sanitize($record), $records), 0, $this->limits->maxObservations);
        }
        $unresolved = is_array($report['unresolved'] ?? null) ? $report['unresolved'] : [];
        $unresolved = array_values(array_filter($unresolved, fn (mixed $item): bool => is_array($item) && (!is_string($item['path'] ?? null) || !$this->sensitivePath($item['path']))));
        usort($unresolved, static fn (array $a, array $b): int => strcmp((string) ($a['path'] ?? ''), (string) ($b['path'] ?? '')) ?: (($a['line'] ?? 0) <=> ($b['line'] ?? 0)));
        $unresolved = array_slice(array_map(fn (array $item): array => $this->sanitize($item), $unresolved), 0, $this->limits->maxObservations);

        $payload = ['direct_facts' => $selectedFacts, 'deterministic_semantic' => $selectedSemantic, 'unresolved' => $unresolved, 'source_excerpts' => []];
        while (strlen($this->encode($payload)) > $this->limits->maxRequestBytes) {
            $group = $payload['deterministic_semantic']['relationships'] !== [] ? 'relationships' : 'capabilities';
            if ($payload['deterministic_semantic'][$group] === []) {
                break;
            }
            array_pop($payload['deterministic_semantic'][$group]);
            $limitations[] = 'Deterministic semantic records were truncated to stay within the configured request size.';
        }
        if (strlen($this->encode($payload)) > $this->limits->maxRequestBytes) {
            $payload['unresolved'] = [];
            $limitations[] = 'Unresolved declarations were omitted to stay within the configured request size.';
        }
        while (strlen($this->encode($payload)) > $this->limits->maxRequestBytes && $payload['direct_facts'] !== []) {
            array_pop($payload['direct_facts']);
            $retainedIds = array_fill_keys(array_column($payload['direct_facts'], 'id'), true);
            foreach (['capabilities', 'relationships'] as $group) {
                $payload['deterministic_semantic'][$group] = array_values(array_filter(
                    $payload['deterministic_semantic'][$group],
                    static fn (array $record): bool => count(array_filter($record['supporting_fact_ids'], static fn (string $id): bool => isset($retainedIds[$id]))) === count($record['supporting_fact_ids']),
                ));
            }
            $limitations[] = 'Direct facts were truncated to stay within the configured request size.';
        }
        $selectedFacts = $payload['direct_facts'];
        $factIds = array_map(static fn (array $fact): string => $fact['id'], $selectedFacts);
        $selectedFiles = [];
        $evidenceIds = [];
        if ($mode === AiContextMode::SelectedSource) {
            if ($sourceIndex === null) {
                throw new LogicException('Selected-source context requires scanner-owned snapshots.');
            }
            $candidates = [];
            foreach ($selectedFacts as $fact) {
                $item = $evidenceById[$fact['evidence_id']];
                if (!is_string($item['path'] ?? null) || !is_int($item['start_line'] ?? null) || !is_int($item['end_line'] ?? null)) {
                    continue;
                }
                $candidates[$fact['evidence_id']] = $item;
            }
            foreach ($candidates as $evidenceId => $item) {
                $overlaps = false;
                foreach ($selectedFiles as $selectedFile) {
                    if ($selectedFile['path'] === $item['path']
                        && $item['start_line'] <= $selectedFile['original_end_line']
                        && $item['end_line'] >= $selectedFile['original_start_line']) {
                        $overlaps = true;
                        break;
                    }
                }
                if ($overlaps) {
                    $limitations[] = 'An overlapping source excerpt was omitted in favor of a more relevant selected range.';
                    continue;
                }
                if (count($selectedFiles) >= $this->limits->maxExcerpts) {
                    $limitations[] = 'Source excerpts were truncated by the configured excerpt count limit.';
                    break;
                }
                $file = $fileByPath[$item['path']] ?? null;
                if ($file === null || $file->sha256 !== ($item['sha256'] ?? null)) {
                    throw new LogicException('AI context source snapshot does not match validated report evidence.');
                }
                if ($this->sensitivePath($item['path'])) {
                    $limitations[] = 'Sensitive file category was excluded: ' . $item['path'];
                    continue;
                }
                $excerpt = $this->excerpt($file->sourceBytes(), $item['start_line'], $item['end_line']);
                $excerpt = $this->redact($excerpt);
                if ($excerpt === '') {
                    continue;
                }
                if (preg_match('//u', $excerpt) !== 1) {
                    $limitations[] = 'A source excerpt with invalid UTF-8 was excluded.';
                    continue;
                }
                $wasRedacted = $excerpt !== $this->excerpt($file->sourceBytes(), $item['start_line'], $item['end_line']);
                $originalLength = strlen($excerpt);
                $truncated = false;
                if ($originalLength > $this->limits->maxExcerptBytes) {
                    $excerpt = substr($excerpt, 0, $this->limits->maxExcerptBytes);
                    while ($excerpt !== '' && preg_match('//u', $excerpt) !== 1) {
                        $excerpt = substr($excerpt, 0, -1);
                    }
                    $truncated = true;
                }
                if (strlen($excerpt) < $originalLength) {
                    $limitations[] = 'One or more source excerpts were truncated by the per-excerpt byte limit.';
                }
                $selectedEndLine = $item['start_line'] + substr_count($excerpt, "\n");
                $excerptId = 'excerpt-' . substr(hash('sha256', $evidenceId . "\0" . $item['path'] . "\0" . $item['start_line'] . "\0" . $selectedEndLine . "\0" . $excerpt), 0, 40);
                $entry = ['excerpt_id' => $excerptId, 'original_evidence_id' => $evidenceId, 'path' => $item['path'], 'original_start_line' => $item['start_line'], 'original_end_line' => $item['end_line'], 'selected_start_line' => $item['start_line'], 'selected_end_line' => $selectedEndLine, 'redacted' => $wasRedacted, 'truncated' => $truncated, 'bytes' => strlen($excerpt), 'text' => $excerpt];
                $candidate = $payload;
                $candidate['source_excerpts'][] = $entry;
                if (strlen($this->encode($candidate)) > $this->limits->maxRequestBytes) {
                    $limitations[] = 'Source excerpts were truncated by the configured total request size limit.';
                    break;
                }
                $payload = $candidate;
                $evidenceIds[] = $excerptId;
                $selectedFiles[] = ['excerpt_id' => $excerptId, 'original_evidence_id' => $evidenceId, 'path' => $item['path'], 'original_start_line' => $item['start_line'], 'original_end_line' => $item['end_line'], 'selected_start_line' => $item['start_line'], 'selected_end_line' => $selectedEndLine, 'redacted' => $wasRedacted, 'truncated' => $truncated, 'bytes' => strlen($excerpt)];
            }
        }
        if ($mode === AiContextMode::FactsOnly) {
            $limitations[] = 'No source excerpts are included in facts-only context.';
        }
        $json = $this->encode($payload);
        if (strlen($json) > $this->limits->maxRequestBytes) {
            throw new LogicException('AI context exceeded its configured total request size limit.');
        }
        return new AiContext($mode, $json, $selectedFiles, $factIds, $evidenceIds, array_values(array_unique($limitations)), $this->limits);
    }

    /**
     * @param array<string|int, mixed> $value
     * @return array<string|int, mixed>
     */
    private function sanitize(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_string($key) && preg_match('/(?:api[_-]?key|token|password|secret|authorization|private[_-]?key)/i', $key) === 1) {
                $value[$key] = '[REDACTED]';
                continue;
            }
            if (is_string($item)) {
                $value[$key] = $this->redact($item);
            } elseif (is_array($item)) {
                $value[$key] = $this->sanitize($item);
            } elseif (is_object($item) && $item instanceof \stdClass) {
                $value[$key] = $this->sanitize((array) $item);
            }
        }
        return $value;
    }

    private function sensitivePath(string $path): bool
    {
        return preg_match('~(?:^|/)(?:(?:\.env(?:\.[^/]*)?|\.netrc|\.npmrc|auth\.json|id_(?:rsa|ed25519)|[^/]*private[-_]?key[^/]*|[^/]*\.(?:pem|p12|pfx))|(?:secrets?|credentials?)[^/]*(?:/|$)|(?:private|\.ssh|certificates?)(?:/|$))~i', $path) === 1;
    }

    private function redact(string $value): string
    {
        if (preg_match('//u', $value) !== 1) {
            $encoded = json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE);
            $decoded = is_string($encoded) ? json_decode($encoded) : null;
            $value = is_string($decoded) ? $decoded : '[INVALID UTF-8 OMITTED]';
        }
        if (preg_match('/^(?:fact|ev|cap|rel|ai|unknown)-[a-f0-9]{40,64}$/', $value) === 1) {
            return $value;
        }
        $patterns = [
            '~(\bAuthorization["\']?\s*:\s*["\']?)(?:Bearer|Basic)\s+["\']?[^\s"\'`,;}\r\n]+~i' => '$1[REDACTED AUTHORIZATION]',
            '~(["\']?(?:api[_-]?key|access[_-]?token|refresh[_-]?token|password|secret|authorization|client[_-]?secret|private[_-]?key)["\']?\s*(?:=>|:)\s*)(?:"[^"]*"|\'[^\']*\'|[^\s,;}]*)~i' => '$1[REDACTED]',
            '~\b(?:api[_-]?key|access[_-]?token|refresh[_-]?token|password|secret|authorization|client[_-]?secret|private[_-]?key)\b(\s*=\s*)(?:"[^"]*"|\'[^\']*\'|[^\s,;}]*)~i' => '$1[REDACTED]',
            '~\b(?:Bearer|Basic)\s+[^\s"\'`,;}\r\n]+~i' => '[REDACTED AUTHORIZATION]',
            '~\b(?:mysql|postgres(?:ql)?|mongodb(?:\+srv)?):\/\/[^\s"\']+~i' => '[REDACTED CONNECTION STRING]',
            '~\b(?:sk-[A-Za-z0-9_-]{16,}|AKIA[0-9A-Z]{16}|gh[pousr]_[A-Za-z0-9]{20,})\b~' => '[REDACTED]',
            '~-----BEGIN [A-Z ]*PRIVATE KEY-----.*?-----END [A-Z ]*PRIVATE KEY-----~s' => '[REDACTED PRIVATE KEY]',
        ];
        foreach ($patterns as $pattern => $replacement) {
            $value = $this->replacePreservingLines($value, $pattern, $replacement);
        }
        return $value;
    }

    private function replacePreservingLines(string $value, string $pattern, string $replacement): string
    {
        return preg_replace_callback($pattern, static function (array $matches) use ($replacement): string {
            $redacted = preg_replace_callback('/\$(\d+)/', static fn (array $index): string => $matches[(int) $index[1]] ?? '', $replacement) ?? '[REDACTED]';
            preg_match_all('/\r\n|\r|\n/', $matches[0], $lineBreaks);
            preg_match_all('/\r\n|\r|\n/', $redacted, $retainedLineBreaks);
            $remainingLineBreaks = array_slice($lineBreaks[0], count($retainedLineBreaks[0]));

            return $redacted . implode('', $remainingLineBreaks);
        }, $value) ?? '[REDACTED]';
    }

    private function excerpt(string $bytes, int $startLine, int $endLine): string
    {
        $lines = preg_split('/\r\n|\n|\r/', $bytes) ?: [];
        return implode("\n", array_slice($lines, max(0, $startLine - 1), max(1, $endLine - $startLine + 1)));
    }

    /** @param array<string, mixed> $value */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
