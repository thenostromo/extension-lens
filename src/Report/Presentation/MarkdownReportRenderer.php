<?php

declare(strict_types=1);

namespace ExtensionLens\Report\Presentation;

/** Presents selected v4/v5 report fields without performing further analysis. */
final class MarkdownReportRenderer implements ReportPresentationInterface
{
    private const ITEM_LIMIT = 100;
    private const EVIDENCE_LIMIT = 300;

    /** @param array<string, mixed> $report */
    public function renderReport(array $report): string
    {
        $version = $report['schema_version'] ?? null;
        if (!in_array($version, ['4.0.0', '5.0.0'], true)) {
            throw new \InvalidArgumentException('Markdown presentation supports report contracts 4.0.0 and 5.0.0.');
        }

        $this->facts = $this->indexRecords($report['facts'] ?? []);
        $this->evidence = $this->indexRecords($report['evidence'] ?? []);
        $this->usedFacts = [];
        $this->currentStatus = is_string($report['analysis']['status'] ?? null) ? $report['analysis']['status'] : 'NOT_ANALYZED';
        $lines = ['# ExtensionLens report', '', '## Extension overview', ''];
        $metadata = $report['platform']['plugin_metadata'] ?? [];
        $this->pair($lines, 'Package', $metadata['package_name'] ?? null);
        $this->pair($lines, 'Target', $report['target'] ?? null);
        $this->pair($lines, 'Declared version', $metadata['declared_version'] ?? null);
        $this->pair($lines, 'Plugin class', $metadata['plugin_class'] ?? null);
        $detection = $report['platform']['detection'] ?? [];
        $this->pair($lines, 'Platform detection', $detection['status'] ?? 'NOT_ANALYZED');
        $this->pair($lines, 'Detection indicators', $this->join($detection['indicators'] ?? []));
        $this->pair($lines, 'Dependencies', $this->pairs($metadata['dependencies'] ?? []));
        $this->pair($lines, 'Declared compatibility', $this->pairs($metadata['compatibility'] ?? []));
        $this->pair($lines, 'Labels', $this->pairs($metadata['labels'] ?? []));
        $metadataFactIds = array_values(array_filter(is_array($metadata['fact_ids'] ?? null) ? $metadata['fact_ids'] : [], 'is_string'));
        if ($metadataFactIds !== []) {
            $lines[] = '- Metadata evidence:' . $this->refs($metadataFactIds);
        }
        $detectionFactIds = array_values(array_filter(is_array($detection['fact_ids'] ?? null) ? $detection['fact_ids'] : [], 'is_string'));
        if ($detectionFactIds !== []) {
            $lines[] = '- Detection evidence:' . $this->refs($detectionFactIds);
        }
        if (($metadata['compatibility'] ?? []) !== []) {
            $lines[] = '- Declared compatibility is not a verified compatibility guarantee.';
        }

        $analysis = $report['analysis'] ?? [];
        $coverage = $report['coverage'] ?? [];
        $sourceIndex = $report['source_index'] ?? [];
        $lines = [...$lines, '', '## Analysis summary', ''];
        $this->pair($lines, 'Status', $analysis['status'] ?? 'NOT_ANALYZED');
        $this->pair($lines, 'Stage', $analysis['stage'] ?? 'unknown');
        $this->pair($lines, 'Indexed files', $coverage['indexed_files'] ?? count($sourceIndex['files'] ?? []));
        $this->pair($lines, 'Parsed PHP files', $coverage['parsed_php_files'] ?? null);
        $this->pair($lines, 'Coverage', $this->summarize($coverage));
        $this->pair($lines, 'Unresolved declarations', count($report['unresolved'] ?? []));
        $this->pair($lines, 'Analysis message', $analysis['message'] ?? null);

        if (($version === '5.0.0') && is_array($report['semantic'] ?? null)) {
            $lines = [...$lines, '', '## Functional capabilities', '', 'These are deterministic semantic observations derived from direct facts; they are not direct source facts.', ''];
            $capabilities = $report['semantic']['capabilities'] ?? [];
            if ($capabilities === []) {
                $lines[] = (($report['semantic']['coverage']['status'] ?? null) === 'NOT_ANALYZED')
                    ? 'Semantic capability analysis was not performed for this report.'
                    : 'No supported semantic capabilities were reported.';
            } else {
                $this->records($lines, $capabilities, function (array $item): string {
                    return '**' . self::text($item['category'] ?? 'Capability') . ': ' . self::text($item['title'] ?? 'Observation') . '** — '
                        . self::text($item['description'] ?? '') . self::refs($item['supporting_fact_ids'] ?? [])
                        . self::limitations($item['limitations'] ?? []);
                });
            }
        }

        $lines = [...$lines, '', '## Integration points', ''];
        if (($report['platform']['selection'] ?? 'auto') === 'none') {
            $lines[] = 'Shopware-specific integration points were not analyzed because platform analysis was disabled.';
        } else {
            $this->integrationSections($lines, $report['platform'] ?? []);
        }

        if (($version === '5.0.0') && is_array($report['semantic'] ?? null)) {
            $lines = [...$lines, '', '## Component relationships', ''];
            $this->records($lines, $report['semantic']['relationships'] ?? [], function (array $item): string {
                return self::text($item['kind'] ?? 'Relationship') . ': '
                    . self::code($item['from'] ?? $item['source'] ?? 'unknown') . ' → '
                    . self::code($item['to'] ?? $item['target'] ?? 'unknown')
                    . self::text(' — ' . (string) ($item['description'] ?? ''))
                    . self::refs($item['supporting_fact_ids'] ?? []) . self::limitations($item['limitations'] ?? []);
            });
        }

        $lines = [...$lines, '', '## Unresolved declarations', ''];
        $this->records($lines, $report['unresolved'] ?? [], function (array $item): string {
            $location = $this->location($item['path'] ?? null, $item['line'] ?? null, $item['start_line'] ?? null);
            return '**' . self::text($item['kind'] ?? 'Unresolved') . '** — '
                . self::text($item['message'] ?? $item['reason'] ?? 'The declaration could not be resolved statically.')
                . ' (' . $location . '; ' . self::text($item['resolution'] ?? 'UNRESOLVED') . ')'
                . self::refs($item['fact_ids'] ?? []);
        });

        $lines = [...$lines, '', '## Evidence references', ''];
        $this->evidenceAppendix($lines);
        $lines = [...$lines, '', '## Analysis limitations', '',
            '- Extension code is not executed and runtime behavior is not verified.',
            '- Effective container configuration and database state are not resolved or checked.',
            '- Declared compatibility does not guarantee compatibility.',
            '- Dynamic and unsupported declarations remain unresolved.',
            '- The report does not reconstruct complete business logic.',
            '- Markdown rendering is not a general-purpose secret scanner.', ''];

        return implode("\n", $lines);
    }

    /** @var array<string, array<string, mixed>> */
    private array $facts = [];
    /** @var array<string, array<string, mixed>> */
    private array $evidence = [];
    /** @var array<string, true> */
    private array $usedFacts = [];
    private string $currentStatus = 'NOT_ANALYZED';

    /**
     * @param list<string> $lines
     * @param array<array-key, mixed> $platform
     */
    private function integrationSections(array &$lines, array $platform): void
    {
        $groups = [
            'HTTP routes and imports' => ['routes', 'route_imports'],
            'Event subscribers' => ['subscribers'],
            'Console commands' => ['commands'],
            'Scheduled tasks and handlers' => ['scheduled_tasks', 'scheduled_task_handlers'],
            'Services, aliases, factories and decoration' => ['services'],
            'Configuration declarations and access' => ['configuration', 'system_config_accesses', 'configuration_files'],
            'Migrations' => ['migrations'],
            'Data Abstraction Layer' => ['dal'],
            'Plugin lifecycle' => ['lifecycle'],
        ];
        foreach ($groups as $title => $keys) {
            $records = [];
            foreach ($keys as $key) {
                foreach (($platform[$key] ?? []) as $record) {
                    if (is_array($record)) {
                        $record['_presentation_kind'] = $key;
                        $records[] = $record;
                    }
                }
            }
            $lines[] = '### ' . $title;
            $lines[] = '';
            if ($records === []) {
                $lines[] = (($this->facts === []) && $this->currentStatus === 'NOT_ANALYZED')
                    ? 'This area was not analyzed because no supported source files were indexed.'
                    : 'No supported findings were reported in this analyzed area.';
            } else {
                $this->records($lines, $records, fn (array $item): string => $this->integrationDescription($item));
            }
            $lines[] = '';
        }
    }

    /** @param array<string, mixed> $item */
    private function integrationDescription(array $item): string
    {
        $kind = $item['_presentation_kind'] ?? '';
        $factIds = [];
        foreach (['fact_id', 'service_tag_fact_id'] as $field) {
            if (is_string($item[$field] ?? null)) {
                $factIds[] = $item[$field];
            }
        }
        foreach (['handler_fact_ids', 'registration_fact_ids'] as $field) {
            if (is_array($item[$field] ?? null)) {
                $factIds = [...$factIds, ...$item[$field]];
            }
        }
        foreach (($item['tags'] ?? []) as $tag) {
            if (is_array($tag) && is_string($tag['fact_id'] ?? null)) {
                $factIds[] = $tag['fact_id'];
            }
        }
        if ($kind === 'routes') {
            if (($item['method'] ?? null) === null) {
                $text = 'Class-level route defaults';
                if (is_string($item['path'] ?? null)) {
                    $text .= ' include path ' . self::code($item['path']);
                }
                if (is_array($item['scope'] ?? null) && $item['scope'] !== []) {
                    $text .= ' and scope ' . self::text(implode(', ', $item['scope']));
                }
                $text .= '; these defaults are not standalone endpoints.';
                return $text . self::refs(array_values(array_filter($factIds, 'is_string')));
            }
            $text = 'Route';
            if (is_string($item['name'] ?? null)) {
                $text .= ' ' . self::code($item['name']);
            }
            if (is_string($item['path'] ?? null)) {
                $text .= ' at ' . self::code($item['path']);
            }
            if (is_array($item['methods'] ?? null) && $item['methods'] !== []) {
                $text .= ' (' . self::text(implode(', ', $item['methods'])) . ')';
            }
            $text .= ' declared on ' . self::code(($item['controller'] ?? 'unknown') . '::' . $item['method']) . '.';
            if (is_array($item['scope'] ?? null) && $item['scope'] !== []) {
                $text .= ' Scope: ' . self::text(implode(', ', $item['scope'])) . '.';
            }
        } elseif ($kind === 'route_imports') {
            $text = 'Route import declares resource ' . self::code($item['resource'] ?? 'unknown') . ' (' . self::text($item['type'] ?? 'unspecified') . ').';
        } elseif ($kind === 'subscribers') {
            $text = 'Subscriber ' . self::code($item['class'] ?? 'unknown') . ' declares ';
            $subs = [];
            foreach (($item['subscriptions'] ?? []) as $subscription) {
                $entry = self::code($subscription['event'] ?? 'dynamic event') . ' → ' . self::code($subscription['handler'] ?? 'unknown handler');
                if (is_int($subscription['priority'] ?? null)) {
                    $entry .= ' (priority ' . $subscription['priority'] . ')';
                }
                $subs[] = $entry;
                if (is_string($subscription['fact_id'] ?? null)) {
                    $factIds[] = $subscription['fact_id'];
                }
            }
            $text .= implode('; ', $subs) . '. Registration evidence is static and does not establish runtime registration.';
            foreach (($item['registration_declarations'] ?? []) as $reg) {
                if (is_string($reg['fact_id'] ?? null)) {
                    $factIds[] = $reg['fact_id'];
                }
            }
        } elseif ($kind === 'commands') {
            $text = 'Command ' . self::code($item['name'] ?? 'unknown');
            if (is_string($item['handler'] ?? null)) {
                $text .= ' declares method ' . self::code(($item['class'] ?? 'unknown') . '::' . $item['handler']);
            }
            if (is_string($item['description'] ?? null)) {
                $text .= ': ' . self::text($item['description']);
            }
            $text .= '.';
        } elseif ($kind === 'scheduled_tasks') {
            $text = 'Task ' . self::code($item['technical_name'] ?? 'unknown');
            if (is_int($item['default_interval_seconds'] ?? null)) {
                $text .= ' declares an interval of ' . $item['default_interval_seconds'] . ' seconds';
            }
            if (($item['handler_classes'] ?? []) !== []) {
                $text .= '; declared handlers: ' . self::text(implode(', ', $item['handler_classes']));
            }
            $text .= '.';
        } elseif ($kind === 'scheduled_task_handlers') {
            $text = 'Handler relationship: ' . self::code($item['task_class'] ?? 'unknown') . ' → ' . self::code($item['handler_class'] ?? 'unknown');
            if (is_string($item['method'] ?? null)) {
                $text .= '::' . self::code($item['method']);
            }
            $text .= '.';
        } elseif ($kind === 'services') {
            $text = strtoupper((string) ($item['kind'] ?? 'service')) . ' ' . self::code($item['id'] ?? 'unknown');
            if (is_string($item['class'] ?? null) && $item['class'] !== '') {
                $text .= ' class ' . self::code($item['class']);
            }
            if (is_string($item['alias_target'] ?? null) && $item['alias_target'] !== '') {
                $text .= ' aliases ' . self::code($item['alias_target']);
            }
            if (is_string($item['factory'] ?? null) && $item['factory'] !== '') {
                $text .= ' declares factory ' . self::code($item['factory']);
            } elseif (($item['factory'] ?? null) === true) {
                $text .= ' declares a factory';
            }
            if (is_string($item['decorates'] ?? null) && $item['decorates'] !== '') {
                $text .= ' decorates ' . self::code($item['decorates']);
            }
            if (is_array($item['tags'] ?? null) && $item['tags'] !== []) {
                $text .= '; tags: ' . self::text(implode(', ', array_filter(array_column($item['tags'], 'name'), 'is_string')));
            }
            $text .= '.';
        } elseif ($kind === 'system_config_accesses') {
            $text = 'System configuration ' . self::code($item['key'] ?? 'dynamic key') . ' accessed with ' . self::code($item['method'] ?? 'unknown method') . '.';
        } elseif ($kind === 'configuration_files') {
            $text = 'Configuration file ' . self::code($item['path'] ?? 'path unavailable') . ' (' . self::text($item['type'] ?? 'unknown format') . ') has inventory status ' . self::text($item['status'] ?? 'unknown') . '.';
        } elseif ($kind === 'configuration') {
            $text = 'Configuration field ' . self::code($item['name'] ?? 'unnamed') . ' (' . self::text($item['type'] ?? 'type unknown') . ')';
            if (is_array($item['labels'] ?? null) && $item['labels'] !== []) {
                $text .= '; labels: ' . self::text($this->pairs($item['labels']));
            }
            $text .= '; default value present: ' . $this->yesNo($item['has_default'] ?? null) . '. The default value itself is omitted.';
        } elseif ($kind === 'migrations') {
            $text = 'Migration ' . self::code($item['class'] ?? 'unknown');
            if (is_int($item['creation_timestamp'] ?? null)) {
                $text .= ' has timestamp ' . $item['creation_timestamp'];
            }
            $ops = $item['operation_categories'] ?? [];
            $text .= '. Declares update=' . $this->yesNo($item['has_update'] ?? null) . ', updateDestructive=' . $this->yesNo($item['has_update_destructive'] ?? null) . '.';
            $text .= is_array($ops) && $ops !== [] ? ' Statically classified operation categories: ' . self::text(implode(', ', $ops)) . '.' : ' No database operation category was statically classified.';
        } elseif ($kind === 'dal') {
            $text = self::text($item['kind'] ?? 'DAL declaration') . ' ' . self::code($item['class'] ?? 'unknown');
            if (is_string($item['entity_name'] ?? null)) {
                $text .= ' declares entity ' . self::code($item['entity_name']);
            }
            if (is_string($item['related_definition_class'] ?? null)) {
                $text .= ' related to ' . self::code($item['related_definition_class']);
            }
            foreach (($item['fields'] ?? []) as $field) {
                $text .= '; field ' . self::code($field['storage_name'] ?? 'unknown') . ' (' . self::text($field['type'] ?? 'unknown type') . ')';
                if (is_string($field['fact_id'] ?? null)) {
                    $factIds[] = $field['fact_id'];
                }
            }
            $text .= '.';
        } elseif ($kind === 'lifecycle') {
            $text = 'Plugin lifecycle method ' . self::code(($item['class'] ?? 'unknown') . '::' . ($item['method'] ?? 'unknown'));
            if (($item['visible_calls'] ?? []) !== []) {
                $text .= ' contains visible calls: ' . self::text(implode(', ', $item['visible_calls']));
            }
            $text .= '.';
        } else {
            $text = 'Configuration declaration recorded.';
        }
        return $text . self::refs(array_values(array_filter($factIds, 'is_string')));
    }

    /** @param list<string> $lines @param mixed $records @param callable(array<string, mixed>): string $formatter */
    private function records(array &$lines, mixed $records, callable $formatter): void
    {
        if (!is_array($records) || $records === []) {
            $lines[] = 'No supported findings were reported.';
            return;
        }
        $count = count($records);
        foreach (array_slice($records, 0, self::ITEM_LIMIT) as $record) {
            if (is_array($record)) {
                $lines[] = '- ' . $formatter($record);
            }
        }
        if ($count > self::ITEM_LIMIT) {
            $omitted = $count - self::ITEM_LIMIT;
            $lines[] = '- ' . $omitted . ' additional ' . ($omitted === 1 ? 'record' : 'records') . ' omitted by the presentation limit.';
        }
    }

    /** @param list<string> $lines */
    private function evidenceAppendix(array &$lines): void
    {
        $ids = array_keys($this->usedFacts);
        sort($ids, SORT_STRING);
        if ($ids === []) {
            $lines[] = 'No evidence-backed findings were included.';
            return;
        }
        $shown = 0;
        foreach ($ids as $id) {
            if ($shown >= self::EVIDENCE_LIMIT) {
                break;
            }
            $fact = $this->facts[$id] ?? null;
            if ($fact === null) {
                continue;
            }
            $evidenceId = $fact['evidence_id'] ?? null;
            $evidence = is_string($evidenceId) ? ($this->evidence[$evidenceId] ?? null) : null;
            if ($evidence === null) {
                continue;
            }
            $lines[] = '- Fact ' . self::code($id) . '; evidence ' . self::code($evidenceId) . ' — ' . $this->location($evidence['path'] ?? null, $evidence['start_line'] ?? null, $evidence['end_line'] ?? null) . '.';
            $shown++;
        }
        if (count($ids) > self::EVIDENCE_LIMIT) {
            $lines[] = '- ' . (count($ids) - self::EVIDENCE_LIMIT) . ' evidence references omitted by the presentation limit.';
        }
    }

    /**
     * @param mixed $records
     * @return array<string, array<string, mixed>>
     */
    private function indexRecords(mixed $records): array
    {
        $indexed = [];
        if (is_array($records)) {
            foreach ($records as $record) {
                if (is_array($record) && is_string($record['id'] ?? null)) {
                    $indexed[$record['id']] = $record;
                }
            }
        }
        return $indexed;
    }

    /** @param list<string> $ids */
    private function refs(array $ids): string
    {
        $valid = array_values(array_filter($ids, 'is_string'));
        foreach ($valid as $id) {
            $this->usedFacts[$id] = true;
        }
        return $valid === [] ? '' : ' ' . implode(' ', array_map(static fn (string $id): string => '[fact: ' . self::code($id) . ']', $valid));
    }

    /** @param list<string> $lines */
    private function pair(array &$lines, string $label, mixed $value): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }
        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        }
        $lines[] = '- **' . self::text($label) . ':** ' . self::text((string) $value);
    }

    private function location(mixed $path, mixed $line, mixed $end): string
    {
        $result = self::code(is_string($path) ? $path : 'path unavailable');
        if (is_int($line) && $line > 0) {
            $result .= ':' . $line;
            if (is_int($end) && $end >= $line && $end !== $line) {
                $result .= '–' . $end;
            }
        }
        return $result;
    }

    private function summarize(mixed $coverage): string
    {
        if (!is_array($coverage) || $coverage === []) {
            return 'not available';
        }
        $parts = [];
        foreach ($coverage as $key => $value) {
            if (is_scalar($value)) {
                $parts[] = self::text((string) $key) . '=' . self::text((string) $value);
            }
        }
        return implode(', ', $parts);
    }

    private function pairs(mixed $value): string
    {
        if (!is_array($value)) {
            return '';
        }
        $pairs = [];
        foreach ($value as $key => $item) {
            if (is_scalar($item)) {
                $pairs[] = (string) $key . ': ' . (string) $item;
            }
        }
        return implode('; ', $pairs);
    }

    private function join(mixed $value): string
    {
        return is_array($value) ? implode(', ', array_filter($value, 'is_string')) : '';
    }
    private function yesNo(mixed $value): string
    {
        return $value === true ? 'yes' : ($value === false ? 'no' : 'unknown');
    }

    /** @param list<mixed> $values */
    private static function limitations(array $values): string
    {
        return $values === [] ? '' : ' Limitations: ' . self::text(implode('; ', array_filter($values, 'is_string'))) . '.';
    }

    private static function code(mixed $value): string
    {
        $value = self::plain((string) $value);
        $fence = '`';
        while (str_contains($value, $fence)) {
            $fence .= '`';
        }
        return $fence . $value . $fence;
    }

    private static function text(string $value): string
    {
        $value = self::plain($value);
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return strtr($value, ['\\' => '\\\\', '`' => '\\`', '*' => '\\*', '_' => '\\_', '{' => '\\{', '}' => '\\}', '[' => '\\[', ']' => '\\]', '(' => '\\(', ')' => '\\)', '#' => '\\#', '+' => '\\+', '!' => '\\!', '|' => '\\|', '>' => '\\>']);
    }

    private static function plain(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F-\x9F]/u', ' ', $value) ?? '';
        return preg_replace('/\s+/u', ' ', $value) ?? '';
    }
}
