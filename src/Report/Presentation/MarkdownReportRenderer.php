<?php

declare(strict_types=1);

namespace ExtensionLens\Report\Presentation;

/** Presents selected validated v4-v7 report fields without performing further analysis. */
final class MarkdownReportRenderer implements ReportPresentationInterface
{
    private const ITEM_LIMIT = 100;
    private const EVIDENCE_LIMIT = 300;
    private const EXCERPT_REFERENCE_LIMIT = 50;

    /** Escapes untrusted prose with the literal handling used by detailed reports. */
    public static function textForPresentation(string $value): string
    {
        return self::text($value);
    }

    /** Renders untrusted content as a safe literal inline code span. */
    public static function codeForPresentation(mixed $value): string
    {
        return self::code($value);
    }

    /** Converts known report identifiers to readable labels and safely renders unknown labels. */
    public static function labelForPresentation(mixed $value): string
    {
        return self::displayLabel($value);
    }

    /** @param array<string, mixed> $report */
    public function renderReport(array $report): string
    {
        $report = $this->normalizeMap($report);
        $version = $report['schema_version'] ?? null;
        $qa = null;
        $qaAnalysis = null;
        $qaUpstreamVersion = null;
        if (in_array($version, ['7.0.0', '7.0.1'], true)) {
            if (!is_array($report['upstream_report'] ?? null) || !is_array($report['qa'] ?? null)) {
                throw new \InvalidArgumentException('QA Markdown presentation requires an upstream report and QA section.');
            }
            $qa = $report['qa'];
            $qaAnalysis = is_array($report['analysis'] ?? null) ? $report['analysis'] : [];
            $qaUpstreamVersion = $report['upstream_report']['schema_version'] ?? null;
            $report = $this->normalizeMap($report['upstream_report']);
            $version = $report['schema_version'] ?? null;
        }
        if (!in_array($version, ['4.0.0', '5.0.0', '5.0.1', '6.0.0'], true)) {
            throw new \InvalidArgumentException('Markdown presentation supports report contracts 4.0.0 through 7.0.1.');
        }

        $this->facts = $this->indexRecords($report['facts'] ?? []);
        $this->evidence = $this->indexRecords($report['evidence'] ?? []);
        $this->shortFactRefs = [];
        $this->shortExcerptRefs = [];
        $this->selectedExcerpts = [];
        $this->omittedEvidenceRefs = [];
        $this->omittedExcerptRefs = [];
        $this->invalidAiReferences = 0;
        $this->currentAiSelectedFactIds = [];
        $this->currentStatus = is_string($report['analysis']['status'] ?? null) ? $report['analysis']['status'] : 'NOT_ANALYZED';
        $this->currentUpstreamStatus = is_string($report['analysis']['upstream_status'] ?? null) ? $report['analysis']['upstream_status'] : null;
        $lines = ['# ExtensionLens report', '', '## Extension overview', ''];
        $metadata = $report['platform']['plugin_metadata'] ?? [];
        $this->pair($lines, 'Package', $metadata['package_name'] ?? null);
        $this->pair($lines, 'Target', $report['target'] ?? null);
        $this->pair($lines, 'Declared version', $metadata['declared_version'] ?? null);
        $this->pair($lines, 'Plugin class', $metadata['plugin_class'] ?? null, true);
        $detection = $report['platform']['detection'] ?? [];
        $this->pair($lines, 'Platform detection', $detection['status'] ?? 'NOT_ANALYZED');
        $this->pair($lines, 'Detection indicators', $this->join($detection['indicators'] ?? []));
        $this->pair($lines, 'Dependencies', $this->pairs($metadata['dependencies'] ?? []), true);
        $this->pair($lines, 'Declared compatibility', $this->pairs($metadata['compatibility'] ?? []), true);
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

        $platform = $report['platform'] ?? [];
        $platformSelection = $platform['selection'] ?? 'auto';
        $detection = $platform['detection'] ?? [];
        $platformPerformed = $platformSelection === 'shopware'
            || ($platformSelection === 'auto' && (($detection['indicators'] ?? []) !== [] || ($detection['status'] ?? null) === 'CONFIRMED'));
        $platformDetectionUncertain = $platformSelection === 'auto'
            && (($detection['status'] ?? null) === 'INCOMPLETE' || ($detection['coverage_complete'] ?? true) !== true);
        $this->platformCoverageUncertain = $platformDetectionUncertain;
        $platformState = match ($platformSelection) {
            'none' => 'Disabled by --platform=none.',
            'shopware' => 'Shopware analysis was explicitly requested.',
            default => $platformPerformed
                ? ($platformDetectionUncertain
                    ? 'Auto detection selected Shopware analysis from available indicators; coverage remains incomplete or limited.'
                    : 'Auto detection selected the Shopware analyzer.')
                : ($platformDetectionUncertain
                    ? 'Auto detection was incomplete; platform analysis availability is uncertain because indicators may be unavailable or omitted by limits.'
                    : 'Auto detection found no Shopware indicators; platform analysis was skipped.'),
        };
        $this->pair($lines, 'Platform analysis', $platformState);

        if (in_array($version, ['5.0.0', '5.0.1', '6.0.0'], true) && is_array($report['semantic'] ?? null)) {
            $lines = [...$lines, '', '## Functional capabilities', '', 'These are deterministic semantic observations derived from direct facts; they are not direct source facts.', ''];
            $capabilities = $report['semantic']['capabilities'] ?? [];
            $semanticCoverage = $report['semantic']['coverage'] ?? [];
            $this->renderSemanticCoverage($lines, $semanticCoverage);
            if ($capabilities === []) {
                $lines[] = (($semanticCoverage['status'] ?? null) === 'NOT_ANALYZED')
                    ? 'Semantic capability analysis was not performed for this report.'
                    : 'No supported semantic capabilities were reported.';
            } else {
                $this->records($lines, $capabilities, function (array $item): string {
                    $category = self::displayLabel($item['category'] ?? 'Capability');
                    $title = is_string($item['title'] ?? null) ? trim($item['title']) : '';
                    $titlePart = $title !== '' && strcasecmp($title, self::plain(strip_tags($category))) !== 0
                        ? ': ' . self::text($title)
                        : '';
                    return '**' . $category . $titlePart . '** — '
                        . self::text($item['description'] ?? '') . self::refs($item['supporting_fact_ids'] ?? [])
                        . self::limitations($item['limitations'] ?? []);
                });
            }
        }

        $lines = [...$lines, '', '## Integration points', ''];
        if ($platformSelection === 'none') {
            $lines[] = 'Shopware-specific integration points were not analyzed because platform analysis was disabled.';
        } elseif ($platformDetectionUncertain && $this->hasPlatformRecords($platform)) {
            $lines[] = 'Platform detection was incomplete; the records below are available static findings, and empty areas do not establish absence.';
            $this->integrationSections($lines, $platform);
        } elseif (!$platformPerformed) {
            $lines[] = $platformDetectionUncertain
                ? 'Shopware-specific integration point coverage is uncertain because auto detection was incomplete; an empty indicator list does not establish that platform analysis was skipped.'
                : 'Shopware-specific integration points were not analyzed because auto detection skipped the platform analyzer.';
        } else {
            $this->integrationSections($lines, $platform);
        }

        if (in_array($version, ['5.0.0', '5.0.1', '6.0.0'], true) && is_array($report['semantic'] ?? null)) {
            $lines = [...$lines, '', '## Component relationships', ''];
            $relationships = $report['semantic']['relationships'] ?? [];
            if ($relationships === [] && (($semanticCoverage['status'] ?? null) === 'NOT_ANALYZED')) {
                $lines[] = 'Semantic relationship analysis was not performed; no relationship absence is implied.';
            } elseif ($relationships === []) {
                $lines[] = 'No supported semantic relationships were reported.';
            } else {
                $this->records($lines, $relationships, function (array $item): string {
                    return self::displayLabel($item['kind'] ?? 'Relationship') . ': '
                        . self::code($item['from'] ?? $item['source'] ?? 'unknown') . ' → '
                        . self::code($item['to'] ?? $item['target'] ?? 'unknown')
                        . self::text(' — ' . (string) ($item['description'] ?? ''))
                        . self::refs($item['supporting_fact_ids'] ?? []) . self::limitations($item['limitations'] ?? []);
                });
            }
        }

        $lines = [...$lines, '', '## Unresolved declarations', ''];
        $this->records($lines, $report['unresolved'] ?? [], function (array $item): string {
            $location = $this->location($item['path'] ?? null, $item['line'] ?? null, $item['start_line'] ?? null);
            return '**' . self::displayLabel($item['kind'] ?? 'Unresolved') . '** — '
                . self::text($item['message'] ?? $item['reason'] ?? 'The declaration could not be resolved statically.')
                . ' (' . $location . '; ' . self::text($item['resolution'] ?? 'UNRESOLVED') . ')'
                . self::refs($item['fact_ids'] ?? []);
        });

        if ($version === '6.0.0' && is_array($report['ai'] ?? null)) {
            $lines = [...$lines, '', '## AI interpretation', ''];
            $this->renderAi($lines, $report['ai']);
        }

        if ($qa !== null) {
            $lines = [...$lines, '', '## Recommended QA checks', '',
                'These are evidence-backed manual recommendations. They are not executed tests or verified results.', ''];
            $this->pair($lines, 'Overall v7 status', is_string($qaAnalysis['status'] ?? null) ? $qaAnalysis['status'] : 'NOT_ANALYZED');
            $this->pair($lines, 'Upstream report', is_string($qaUpstreamVersion) ? 'contract ' . $qaUpstreamVersion : 'unknown contract');
            $this->pair($lines, 'Upstream analysis status', is_string($qaAnalysis['upstream_status'] ?? null) ? $qaAnalysis['upstream_status'] : 'NOT_ANALYZED');
            $this->pair($lines, 'AI status', is_string($qaAnalysis['ai_status'] ?? null) ? $qaAnalysis['ai_status'] : null);
            $this->pair($lines, 'QA generation status', $qa['status'] ?? 'NOT_ANALYZED');
            $qaCoverage = is_array($qa['coverage'] ?? null) ? $qa['coverage'] : [];
            $this->pair($lines, 'QA coverage', $qaCoverage['status'] ?? 'NOT_ANALYZED');
            $this->pair($lines, 'Generated scenarios', $qaCoverage['scenario_count'] ?? count($qa['scenarios'] ?? []));
            $this->pair($lines, 'Candidate scenarios', $qaCoverage['candidate_count'] ?? null);
            $this->pair($lines, 'Omitted scenarios', $qaCoverage['omitted_count'] ?? 0);
            $this->pair($lines, 'Coverage interpretation', $qaCoverage['result_kind'] ?? 'unknown');
            foreach (is_array($qaCoverage['limitations'] ?? null) ? $qaCoverage['limitations'] : [] as $limitation) {
                if (is_string($limitation)) {
                    $lines[] = '- Limitation: ' . self::text($limitation);
                }
            }
            $scenarios = is_array($qa['scenarios'] ?? null) ? $qa['scenarios'] : [];
            if (($qa['status'] ?? null) === 'NOT_ANALYZED') {
                $lines[] = 'QA scenario generation was not performed because upstream analysis was unavailable.';
            } elseif ($scenarios === []) {
                $lines[] = ($qaCoverage['result_kind'] ?? null) === 'NO_SUPPORTED_RULES_FOR_AVAILABLE_FINDINGS'
                    ? 'Available findings did not match a supported QA rule.'
                    : 'No supported findings produced a manual QA recommendation.';
            } else {
                $lastCategory = null;
                foreach ($scenarios as $scenario) {
                    if (!is_array($scenario)) {
                        continue;
                    }
                    $category = is_string($scenario['category'] ?? null) ? $scenario['category'] : 'Other';
                    if ($category !== $lastCategory) {
                        $lines[] = '### ' . self::displayLabel($category);
                        $lines[] = '';
                        $lastCategory = $category;
                    }
                    $lines[] = '- **' . self::text($scenario['title'] ?? 'Manual check') . '** — ' . self::text($scenario['reason'] ?? 'A static declaration is available for review.')
                        . $this->refs($scenario['fact_ids'] ?? []);
                    $lines[] = '  - **What to verify:** ' . self::text($scenario['verification_question'] ?? 'Review the declaration manually.');
                    foreach (is_array($scenario['prerequisites'] ?? null) ? $scenario['prerequisites'] : [] as $item) {
                        if (is_string($item)) {
                            $lines[] = '  - **Safe setup:** ' . self::text($item);
                        }
                    }
                    foreach (is_array($scenario['steps'] ?? null) ? $scenario['steps'] : [] as $item) {
                        if (is_string($item)) {
                            $lines[] = '  - **Suggested check:** ' . self::text($item);
                        }
                    }
                    foreach (is_array($scenario['limitations'] ?? null) ? $scenario['limitations'] : [] as $item) {
                        if (is_string($item)) {
                            $lines[] = '  - **Unknown:** ' . self::text($item);
                        }
                    }
                    foreach (is_array($scenario['unresolved_references'] ?? null) ? $scenario['unresolved_references'] : [] as $item) {
                        if (is_array($item)) {
                            $lines[] = '  - **Unresolved source:** ' . self::code(is_string($item['locator'] ?? null) ? $item['locator'] : 'locator unavailable') . ' — ' . self::code(is_string($item['path'] ?? null) ? $item['path'] : 'unknown') . ':' . self::text(is_string($item['line'] ?? null) || is_int($item['line'] ?? null) ? (string) $item['line'] : 'unknown') . ' (' . self::text(is_string($item['kind'] ?? null) ? $item['kind'] : 'unresolved') . ')';
                        }
                    }
                    $lines[] = '';
                }
            }
        }

        $lines = [...$lines, '', '## Evidence references', ''];
        $this->evidenceAppendix($lines);
        $lines = [...$lines, '', '## Analysis limitations', '',
            '- Extension code is not executed and runtime behavior is not verified.',
            '- Effective container configuration and database state are not resolved or checked.',
            '- Declared compatibility does not guarantee compatibility.',
            '- Dynamic and unsupported declarations remain unresolved.',
            '- The report does not reconstruct complete business logic.',
            '- Markdown rendering is not a general-purpose secret scanner.', ''];

        return self::escapeStrikethroughDelimiters(implode("\n", $lines));
    }

    /** @var array<string, array<string, mixed>> */
    private array $facts = [];
    /** @var array<string, array<string, mixed>> */
    private array $evidence = [];
    /** @var array<string, string> Original fact ID to short presentation reference. */
    private array $shortFactRefs = [];
    /** @var array<string, string> Original selected excerpt ID to short presentation reference. */
    private array $shortExcerptRefs = [];
    /** @var array<string, array{excerpt_id: string, original_evidence_id: string, path: string, original_start_line: int, original_end_line: int, selected_start_line: int, selected_end_line: int, redacted: bool, truncated: bool, bytes: int}> */
    private array $selectedExcerpts = [];
    /** @var array<string, true> */
    private array $omittedEvidenceRefs = [];
    /** @var array<string, true> */
    private array $omittedExcerptRefs = [];
    private int $invalidAiReferences = 0;
    private string $currentStatus = 'NOT_ANALYZED';
    private bool $platformCoverageUncertain = false;
    /** @var array<string, true> */
    private array $currentAiSelectedFactIds = [];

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
                $lines[] = $this->platformCoverageUncertain
                    ? 'No available findings were reported in this area; incomplete platform detection does not establish absence.'
                    : ($this->currentStatus === 'NOT_ANALYZED'
                    ? 'This area was not analyzed because source analysis returned NOT_ANALYZED.'
                    : 'No supported findings were reported in this analyzed area.');
            } else {
                $this->records($lines, $records, fn (array $item): string => $this->integrationDescription($item));
            }
            $lines[] = '';
        }
    }

    /** @param array<string, mixed> $platform */
    private function hasPlatformRecords(array $platform): bool
    {
        foreach (['routes', 'route_imports', 'subscribers', 'commands', 'scheduled_tasks', 'scheduled_task_handlers', 'services', 'configuration', 'system_config_accesses', 'configuration_files', 'migrations', 'dal', 'lifecycle'] as $key) {
            if (is_array($platform[$key] ?? null) && $platform[$key] !== []) {
                return true;
            }
        }
        return false;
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
            $classOwner = ($item['method'] ?? null) === null ? $this->confirmedClassRouteOwner($item) : null;
            if ($classOwner !== null) {
                $text = 'Class-level route declaration on ' . self::code($classOwner);
                if (is_string($item['name'] ?? null)) {
                    $text .= ' named ' . self::code($item['name']);
                }
                if (is_string($item['path'] ?? null)) {
                    $text .= ' with path ' . self::code($item['path']);
                }
                if (is_array($item['methods'] ?? null) && $item['methods'] !== []) {
                    $text .= ', HTTP methods ' . self::text(implode(', ', $item['methods']));
                }
                if (is_array($item['scope'] ?? null) && $item['scope'] !== []) {
                    $text .= ', scope ' . self::text(implode(', ', $item['scope']));
                }
                $text .= '; class-level route declarations are not standalone endpoints.';
                return $text . self::refs(array_values(array_filter($factIds, 'is_string')));
            }
            $text = 'Route declaration';
            if (is_string($item['name'] ?? null)) {
                $text .= ' ' . self::code($item['name']);
            }
            if (is_string($item['path'] ?? null)) {
                $text .= ' at ' . self::code($item['path']);
            }
            if (is_array($item['methods'] ?? null) && $item['methods'] !== []) {
                $text .= ' (' . self::text(implode(', ', $item['methods'])) . ')';
            }
            if (is_string($item['controller'] ?? null) && is_string($item['method'] ?? null) && $item['method'] !== '') {
                $text .= ' declared on ' . self::code($item['controller'] . '::' . $item['method']) . '.';
            } else {
                $text .= ' handler unresolved (controller or method is not statically established).';
            }
            if (is_array($item['scope'] ?? null) && $item['scope'] !== []) {
                $text .= ' Scope: ' . self::text(implode(', ', $item['scope'])) . '.';
            }
        } elseif ($kind === 'route_imports') {
            $text = 'Route import declares resource ' . self::code($item['resource'] ?? 'unknown') . ' (' . self::text($item['type'] ?? 'unspecified') . ').';
        } elseif ($kind === 'subscribers') {
            $text = 'Subscriber ' . self::code($item['class'] ?? 'unknown');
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
            $text .= ($subs === []
                ? ' has no event mapping that could be statically resolved.'
                : ' declares ' . implode('; ', $subs) . '.') . ' Registration evidence is static and does not establish runtime registration.';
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
                $text .= '; decoration priority ' . (is_int($item['decoration_priority'] ?? null) ? (string) $item['decoration_priority'] : 'unknown');
            }
            if (is_array($item['tags'] ?? null) && $item['tags'] !== []) {
                $text .= '; tags: ' . self::text(implode(', ', array_filter(array_column($item['tags'], 'name'), 'is_string')));
            }
            $text .= '; abstract=' . $this->triState($item['abstract'] ?? null)
                . ', autowire=' . $this->triState($item['autowire'] ?? null)
                . ', autoconfigure=' . $this->triState($item['autoconfigure'] ?? null);
            $sourceFormat = is_string($item['source_format'] ?? null)
                ? $item['source_format']
                : (is_string($item['path'] ?? null) && str_ends_with(strtolower($item['path']), '.xml') ? 'XML' : 'unknown');
            $text .= '; source format ' . self::text($sourceFormat);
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
            if (($item['kind'] ?? null) === 'REPOSITORY_OPERATION') {
                $text = 'DAL repository operation ' . self::code($item['operation'] ?? 'unknown')
                    . ' declared by ' . self::code(($item['class'] ?? 'unknown') . '::' . ($item['method'] ?? 'unknown')) . '.';
                return $text . self::refs(array_values(array_filter($factIds, 'is_string')));
            }
            $text = self::text($item['kind'] ?? 'DAL declaration') . ' ' . self::code($item['class'] ?? 'unknown');
            if (is_string($item['entity_name'] ?? null)) {
                $text .= ' declares entity ' . self::code($item['entity_name']);
            }
            if (is_string($item['related_definition_class'] ?? null)) {
                $text .= ' related to ' . self::code($item['related_definition_class']);
            }
            foreach (($item['fields'] ?? []) as $field) {
                $storage = is_string($field['storage_name'] ?? null) ? $field['storage_name'] : 'unknown';
                $property = is_string($field['property_name'] ?? null) ? $field['property_name'] : 'unknown';
                $text .= '; field storage ' . self::code($storage) . ', property ' . self::code($property)
                    . ' (' . self::text($field['type'] ?? 'unknown type') . ')';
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

    /** @param array<string, mixed> $route */
    private function confirmedClassRouteOwner(array $route): ?string
    {
        $factId = $route['fact_id'] ?? null;
        $fact = is_string($factId) ? ($this->facts[$factId] ?? null) : null;
        $routeEvidence = is_array($fact) ? ($this->evidence[$fact['evidence_id'] ?? ''] ?? null) : null;
        if (!is_array($routeEvidence) || !is_string($routeEvidence['path'] ?? null) || !str_ends_with(strtolower($routeEvidence['path']), '.php')) {
            return null;
        }
        foreach ($this->facts as $candidate) {
            if (($candidate['kind'] ?? null) !== 'ATTRIBUTE' || !is_string($candidate['name'] ?? null)
                || !in_array(ltrim($candidate['name'], '\\'), ['Symfony\\Component\\Routing\\Attribute\\Route', 'Symfony\\Component\\Routing\\Annotation\\Route'], true)) {
                continue;
            }
            $candidateEvidence = $this->evidence[$candidate['evidence_id'] ?? ''] ?? null;
            if (!is_array($candidateEvidence) || ($candidateEvidence['path'] ?? null) !== $routeEvidence['path']) {
                continue;
            }
            $details = is_array($candidate['details'] ?? null) ? $candidate['details'] : [];
            $owner = $details['owner'] ?? null;
            if (($details['owner_kind'] ?? null) !== 'CLASS' || !is_string($owner) || $owner === '') {
                continue;
            }
            if (is_string($route['controller'] ?? null) && $route['controller'] !== '' && ltrim($route['controller'], '\\') !== ltrim($owner, '\\')) {
                continue;
            }
            $start = $routeEvidence['start_line'] ?? null;
            $end = $routeEvidence['end_line'] ?? null;
            $attributeStart = $candidateEvidence['start_line'] ?? null;
            $attributeEnd = $candidateEvidence['end_line'] ?? null;
            if (is_int($start) && is_int($end) && is_int($attributeStart) && is_int($attributeEnd)
                && $start <= $attributeEnd && $attributeStart <= $end) {
                return ltrim($owner, '\\');
            }
        }
        return null;
    }

    /** @param list<string> $lines @param mixed $coverage */
    private function renderSemanticCoverage(array &$lines, mixed $coverage): void
    {
        if (!is_array($coverage)) {
            $lines[] = '**Semantic coverage:** unavailable.';
            return;
        }
        $status = is_string($coverage['status'] ?? null) ? $coverage['status'] : 'UNKNOWN';
        $lines[] = '- **Semantic coverage:** ' . self::text($status)
            . '; capabilities=' . self::text((string) ($coverage['capabilities'] ?? 0))
            . ', relationships=' . self::text((string) ($coverage['relationships'] ?? 0))
            . ', limit reached=' . $this->triState($coverage['limit_reached'] ?? null) . '.';
        if (is_array($coverage['limitations'] ?? null) && $coverage['limitations'] !== []) {
            $lines[] = '- **Semantic limitations:** ' . self::sentence(implode('; ', array_filter($coverage['limitations'], 'is_string')));
        }
    }

    /**
     * @param list<string> $lines
     * @param array<string, mixed> $ai
     */
    private function renderAi(array &$lines, array $ai): void
    {
        $status = is_string($ai['status'] ?? null) ? $ai['status'] : 'UNKNOWN';
        $context = is_array($ai['context_coverage'] ?? null) ? $ai['context_coverage'] : [];
        foreach (($context['selected_files'] ?? []) as $selected) {
            if (!is_array($selected) || !$this->isSelectedExcerpt($selected)) {
                continue;
            }
            $this->selectedExcerpts[$selected['excerpt_id']] = $selected;
        }
        $selectedFactIds = is_array($context['selected_fact_ids'] ?? null) ? $context['selected_fact_ids'] : [];
        $this->currentAiSelectedFactIds = array_fill_keys(array_values(array_filter($selectedFactIds, 'is_string')), true);

        $lines[] = '### AI analysis summary';
        $lines[] = '';
        $this->pair($lines, 'Provider', $ai['provider'] ?? null);
        $this->pair($lines, 'Model', $ai['model'] ?? null);
        if (($ai['provider'] ?? null) === 'mocked') {
            $lines[] = '- This is mocked provider output generated for testing or documentation; it is not a real provider response.';
        }
        $this->pair($lines, 'Overall analysis status', $this->currentStatus);
        $this->pair($lines, 'Upstream analysis status', $this->currentStatus === 'NOT_ANALYZED' ? 'NOT_ANALYZED' : ($this->currentUpstreamStatus ?? $this->currentStatus));
        $this->pair($lines, 'AI interpretation status', $status);
        $transmission = is_array($ai['transmission'] ?? null) ? $ai['transmission'] : [];
        $this->pair($lines, 'Transmission authorized', $this->yesNo($transmission['authorized'] ?? null));
        $this->pair($lines, 'Provider request attempted', $this->yesNo($transmission['attempted'] ?? null));
        $this->pair($lines, 'Context mode', $context['mode'] ?? 'unknown');
        $this->pair($lines, 'Selected facts', $context['fact_count'] ?? count($context['selected_fact_ids'] ?? []));
        $this->pair($lines, 'Selected source excerpts', count($this->selectedExcerpts));
        $this->pair($lines, 'Context bytes', $context['context_bytes'] ?? 0);
        $digest = $context['context_sha256'] ?? null;
        $this->pair($lines, 'Context SHA-256', is_string($digest) ? $digest : null);
        $this->pair($lines, 'Context truncated', $this->yesNo($context['truncated'] ?? null));
        if ($status === 'PREVIEW') {
            $lines[] = '- This is an offline metadata-only preview; no provider request was performed.';
            if (is_array($ai['preview_context'] ?? null)) {
                $lines[] = '- Inspectable context payload is intentionally omitted from Markdown output; use JSON preview output to inspect it.';
            }
        } elseif ($status === 'FAILED') {
            $this->pair($lines, 'AI error code', $ai['error_code'] ?? null);
            $lines[] = '- Provider interpretation was unavailable; validated upstream findings remain available above.';
        } elseif ($status === 'NOT_ANALYZED') {
            $lines[] = '- AI interpretation was unavailable and did not complete with zero observations.';
        }
        $contextLimitations = $context['limitations'] ?? [];
        if (is_array($contextLimitations) && $contextLimitations !== []) {
            $lines[] = '- **Context limitations:** ' . self::sentence(implode('; ', array_filter($contextLimitations, 'is_string')));
        }
        $limitations = $ai['limitations'] ?? [];
        if (is_array($limitations) && $limitations !== []) {
            $lines[] = '- **AI limitations:** ' . self::sentence(implode('; ', array_filter($limitations, 'is_string')));
        }
        $lines[] = '';

        if (in_array($status, ['COMPLETE', 'PARTIAL'], true)) {
            $lines[] = '### AI functional interpretation';
            $lines[] = '';
            $lines[] = 'Provider-generated interpretation of selected static evidence; it is distinct from direct facts and deterministic semantic observations.';
            $lines[] = '';
            $observations = $ai['observations'] ?? [];
            $categoryLabels = [
                'PURPOSE' => 'Purpose', 'FUNCTIONAL_AREA' => 'Functional areas', 'WORKFLOW' => 'Workflows',
                'BUSINESS_CONDITION' => 'Business conditions', 'COMPONENT_INTERACTION' => 'Component interactions',
                'DATA_READ_WRITE' => 'Data reads and writes', 'EXTERNAL_INTEGRATION' => 'External integrations',
                'CONFIGURATION_DEPENDENCY' => 'Configuration dependencies',
            ];
            if (!is_array($observations) || $observations === []) {
                $lines[] = 'The AI interpretation completed without validated observations.';
            } else {
                $groups = [];
                $omittedUnsupported = 0;
                foreach ($observations as $observation) {
                    if (!is_array($observation)) {
                        continue;
                    }
                    if (!$this->hasValidAiSupport($observation)) {
                        $omittedUnsupported++;
                        $this->invalidAiReferences += count(is_array($observation['supporting_fact_ids'] ?? null) ? $observation['supporting_fact_ids'] : [])
                            + count(is_array($observation['source_evidence_ids'] ?? null) ? $observation['source_evidence_ids'] : []);
                        continue;
                    }
                    $groups[(string) ($observation['category'] ?? 'UNKNOWN')][] = $observation;
                }
                ksort($groups, SORT_STRING);
                foreach ($groups as $category => $items) {
                    $lines[] = '#### ' . self::text($categoryLabels[$category] ?? $category);
                    $lines[] = '';
                    $this->records($lines, $items, function (array $item): string {
                        return '**' . self::text($item['title'] ?? 'Interpretation') . '** — '
                            . self::text((string) ($item['description'] ?? ''))
                            . $this->aiFactRefs($item['supporting_fact_ids'] ?? [])
                            . $this->sourceRefs($item['source_evidence_ids'] ?? [])
                            . self::limitations(is_array($item['limitations'] ?? null) ? array_values($item['limitations']) : []);
                    });
                    $lines[] = '';
                }
                if ($omittedUnsupported > 0) {
                    $lines[] = '- ' . $omittedUnsupported . ' AI observation(s) omitted because all supporting references were absent or unavailable.';
                    $lines[] = '';
                }
            }
        }

        $lines[] = '### AI unknowns';
        $lines[] = '';
        $unknowns = $ai['unknowns'] ?? [];
        if (!is_array($unknowns) || $unknowns === []) {
            $lines[] = in_array($status, ['COMPLETE', 'PARTIAL'], true)
                ? 'No AI unknowns were reported.'
                : 'No AI unknowns are available for this status.';
        } else {
            $this->records($lines, $unknowns, function (array $item): string {
                return '**' . self::text($item['question'] ?? 'Unknown question') . '** — '
                    . self::text((string) ($item['reason'] ?? ''))
                    . $this->aiFactRefs($item['supporting_fact_ids'] ?? [])
                    . $this->sourceRefs($item['source_evidence_ids'] ?? []);
            });
        }
        $lines[] = '';
        $lines[] = 'AI interpretations may be incomplete or incorrect. Valid references identify supplied material but do not independently establish correctness; truncation can omit relevant declarations. Runtime behavior, database state, effective configuration, and business outcomes are not verified.';
        $lines[] = '';
    }

    /**
     * @param array<string, mixed> $item
     * @phpstan-assert-if-true array{excerpt_id: string, original_evidence_id: string, path: string, original_start_line: int, original_end_line: int, selected_start_line: int, selected_end_line: int, redacted: bool, truncated: bool, bytes: int} $item
     */
    private function isSelectedExcerpt(array $item): bool
    {
        $validShape = is_string($item['excerpt_id'] ?? null)
            && is_string($item['original_evidence_id'] ?? null)
            && is_string($item['path'] ?? null)
            && !$this->isInvalidRelativePath($item['path'])
            && is_int($item['original_start_line'] ?? null) && is_int($item['original_end_line'] ?? null)
            && is_int($item['selected_start_line'] ?? null) && is_int($item['selected_end_line'] ?? null)
            && $item['original_start_line'] > 0 && $item['original_end_line'] >= $item['original_start_line']
            && $item['selected_start_line'] > 0 && $item['selected_end_line'] >= $item['selected_start_line']
            && is_bool($item['redacted'] ?? null) && is_bool($item['truncated'] ?? null)
            && is_int($item['bytes'] ?? null) && $item['bytes'] >= 0;
        if (!$validShape) {
            return false;
        }
        $original = $this->evidence[$item['original_evidence_id']] ?? null;

        return is_array($original)
            && ($original['path'] ?? null) === $item['path']
            && ($original['start_line'] ?? null) === $item['original_start_line']
            && ($original['end_line'] ?? null) === $item['original_end_line']
            && $item['selected_start_line'] >= $item['original_start_line']
            && $item['selected_end_line'] <= $item['original_end_line'];
    }

    /** @param mixed $ids */
    private function aiFactRefs(mixed $ids): string
    {
        if (!is_array($ids)) {
            return '';
        }
        $valid = [];
        foreach ($ids as $id) {
            if (!is_string($id)) {
                continue;
            }
            $fact = $this->facts[$id] ?? null;
            $evidenceId = is_array($fact) ? ($fact['evidence_id'] ?? null) : null;
            if (isset($this->currentAiSelectedFactIds[$id]) && is_string($evidenceId) && isset($this->evidence[$evidenceId])) {
                $valid[] = $id;
            } else {
                $this->invalidAiReferences++;
            }
        }
        return $this->refs($valid);
    }

    /** @param array<string, mixed> $observation */
    private function hasValidAiSupport(array $observation): bool
    {
        $factIds = is_array($observation['supporting_fact_ids'] ?? null) ? $observation['supporting_fact_ids'] : [];
        foreach ($factIds as $id) {
            if (!is_string($id) || !isset($this->currentAiSelectedFactIds[$id])) {
                continue;
            }
            $fact = $this->facts[$id] ?? null;
            $evidenceId = is_array($fact) ? ($fact['evidence_id'] ?? null) : null;
            if (is_string($evidenceId) && isset($this->evidence[$evidenceId])) {
                return true;
            }
        }
        $excerptIds = is_array($observation['source_evidence_ids'] ?? null) ? $observation['source_evidence_ids'] : [];
        foreach ($excerptIds as $id) {
            if (is_string($id) && isset($this->selectedExcerpts[$id])) {
                return true;
            }
        }
        return false;
    }

    private function isInvalidRelativePath(string $path): bool
    {
        $normalized = str_replace('\\', '/', $path);

        return $path === ''
            || str_starts_with($normalized, '/')
            || (strlen($path) >= 3 && ctype_alpha($path[0]) && $path[1] === ':' && ($path[2] === '/' || $path[2] === '\\'))
            || preg_match('//u', $path) !== 1
            || in_array('..', explode('/', $normalized), true);
    }

    /** @param mixed $ids */
    private function sourceRefs(mixed $ids): string
    {
        if (!is_array($ids)) {
            return '';
        }
        $valid = [];
        foreach (array_values(array_unique(array_filter($ids, 'is_string'))) as $id) {
            if (!isset($this->selectedExcerpts[$id])) {
                $this->invalidAiReferences++;
                continue;
            }
            if (!isset($this->shortExcerptRefs[$id])) {
                if (count($this->shortExcerptRefs) >= self::EXCERPT_REFERENCE_LIMIT) {
                    $this->omittedExcerptRefs[$id] = true;
                    continue;
                }
                $this->shortExcerptRefs[$id] = 'S' . str_pad((string) (count($this->shortExcerptRefs) + 1), 3, '0', STR_PAD_LEFT);
            }
            $valid[] = $this->shortExcerptRefs[$id];
        }
        return $valid === [] ? '' : ' ' . implode(' ', array_map(static fn (string $label): string => '[' . $label . ']', $valid));
    }

    private ?string $currentUpstreamStatus = null;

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
        $labels = $this->shortFactRefs;
        asort($labels, SORT_NATURAL);
        foreach ($labels as $id => $label) {
            $fact = $this->facts[$id] ?? null;
            if ($fact === null) {
                continue;
            }
            $evidenceId = $fact['evidence_id'] ?? null;
            $evidence = is_string($evidenceId) ? ($this->evidence[$evidenceId] ?? null) : null;
            if ($evidence === null) {
                continue;
            }
            $lines[] = '- [' . $label . '] Fact ' . self::code($id) . '; evidence ' . self::code($evidenceId) . ' — ' . $this->location($evidence['path'] ?? null, $evidence['start_line'] ?? null, $evidence['end_line'] ?? null) . '.';
        }
        $excerptLabels = $this->shortExcerptRefs;
        asort($excerptLabels, SORT_NATURAL);
        foreach ($excerptLabels as $id => $label) {
            $excerpt = $this->selectedExcerpts[$id] ?? null;
            if ($excerpt === null) {
                continue;
            }
            $lines[] = '- [' . $label . '] Selected excerpt ' . self::code($id) . '; original evidence ' . self::code($excerpt['original_evidence_id'])
                . ' — ' . $this->location($excerpt['path'], $excerpt['selected_start_line'], $excerpt['selected_end_line'])
                . '; original range ' . $excerpt['original_start_line'] . '–' . $excerpt['original_end_line']
                . '; redacted=' . $this->yesNo($excerpt['redacted']) . ', truncated=' . $this->yesNo($excerpt['truncated'])
                . ', selected bytes=' . $excerpt['bytes'] . '.';
        }
        if ($labels === [] && $this->omittedEvidenceRefs === [] && $excerptLabels === [] && $this->omittedExcerptRefs === [] && $this->invalidAiReferences === 0) {
            $lines[] = 'No evidence-backed findings were included.';
            return;
        }
        if ($this->omittedEvidenceRefs !== []) {
            $lines[] = '- ' . count($this->omittedEvidenceRefs) . ' evidence references omitted by the presentation limit; affected findings are shown without a short citation.';
        }
        if ($this->omittedExcerptRefs !== []) {
            $lines[] = '- ' . count($this->omittedExcerptRefs) . ' selected source references omitted by the presentation limit; affected interpretations are shown without a short citation.';
        }
        if ($this->invalidAiReferences > 0) {
            $lines[] = '- ' . $this->invalidAiReferences . ' invalid or unavailable AI evidence references were omitted.';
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

    /**
     * @param array<string, mixed> $map
     * @return array<string, mixed>
     */
    private function normalizeMap(array $map): array
    {
        foreach ($map as $key => $value) {
            if ($value instanceof \stdClass) {
                $value = get_object_vars($value);
            }
            if (is_array($value)) {
                $value = $this->normalizeMap($value);
            }
            $map[$key] = $value;
        }
        return $map;
    }

    /** @param list<string> $ids */
    private function refs(array $ids): string
    {
        $valid = array_values(array_unique(array_filter($ids, 'is_string')));
        sort($valid, SORT_STRING);
        $labels = [];
        foreach ($valid as $id) {
            $this->assertFactHasEvidence($id);
            if (!isset($this->shortFactRefs[$id])) {
                if (count($this->shortFactRefs) >= self::EVIDENCE_LIMIT) {
                    $this->omittedEvidenceRefs[$id] = true;
                    continue;
                }
                $this->shortFactRefs[$id] = 'F' . str_pad((string) (count($this->shortFactRefs) + 1), 3, '0', STR_PAD_LEFT);
            }
            $labels[] = $this->shortFactRefs[$id];
        }
        return $labels === [] ? '' : ' ' . implode(' ', array_map(static fn (string $label): string => '[' . $label . ']', $labels));
    }

    private function assertFactHasEvidence(string $id): void
    {
        $fact = $this->facts[$id] ?? null;
        $evidenceId = is_array($fact) ? ($fact['evidence_id'] ?? null) : null;
        if (!is_string($evidenceId) || !isset($this->evidence[$evidenceId])) {
            throw new \InvalidArgumentException('Validated report reference is missing its direct fact or evidence record.');
        }
    }

    /** @param list<string> $lines */
    private function pair(array &$lines, string $label, mixed $value, bool $inlineCode = false): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }
        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        }
        $rendered = $inlineCode ? self::code((string) $value) : self::text((string) $value);
        $lines[] = '- **' . self::text($label) . ':** ' . $rendered;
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
                $parts[] = (string) $key . '=' . (string) $value;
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

    private function triState(mixed $value): string
    {
        return is_bool($value) ? ($value ? 'yes' : 'no') : 'unknown';
    }

    /** @param list<mixed> $values */
    private static function limitations(array $values): string
    {
        return $values === [] ? '' : ' Limitations: ' . self::sentence(implode('; ', array_filter($values, 'is_string')));
    }

    private static function sentence(string $value): string
    {
        $rendered = self::text($value);
        return (preg_replace('/[.!?]+$/u', '', $rendered) ?? $rendered) . '.';
    }

    private static function code(mixed $value): string
    {
        $value = self::plain((string) $value);
        if ($value === '') {
            $value = '∅';
        }
        $fence = '`';
        while (str_contains($value, $fence)) {
            $fence .= '`';
        }
        $content = $value;
        if (str_starts_with($content, ' ') || str_ends_with($content, ' ')
            || str_starts_with($content, '`') || str_ends_with($content, '`')) {
            $content = ' ' . $content . ' ';
        }
        return $fence . $content . $fence;
    }

    private static function text(string $value): string
    {
        $value = self::plain($value);
        preg_match_all('~(?:https?://[^\\s<>]+|www\\.[^\\s<>]+|[A-Z0-9._%+-]+@[A-Z0-9.-]+\\.[A-Z]{2,}|(?<![\\pL\\pN_\\\\])(?:[A-Z_][A-Z0-9_]*\\\\)+[A-Z_][A-Z0-9_]*(?:::[A-Z_][A-Z0-9_]*(?:\\(\\))?)?|(?<![\\pL\\pN_\\\\])(?:[A-Za-z_][A-Za-z0-9_]*\\\\)+[A-Za-z_][A-Za-z0-9_]*(?:::[A-Za-z_][A-Za-z0-9_]*(?:\\(\\))?)?)~iu', $value, $matches, PREG_OFFSET_CAPTURE);
        if ($matches[0] === []) {
            return self::escapeTextSegment($value);
        }
        $rendered = '';
        $offset = 0;
        foreach ($matches[0] as [$candidate, $position]) {
            $rendered .= self::escapeTextSegment(substr($value, $offset, $position - $offset));
            $rendered .= self::code($candidate);
            $offset = $position + strlen($candidate);
        }
        return $rendered . self::escapeTextSegment(substr($value, $offset));
    }

    private static function escapeTextSegment(string $value): string
    {
        $value = htmlspecialchars($value, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $value = strtr($value, ['\\' => '\\\\', '`' => '\\`', '*' => '\\*', '[' => '\\[', ']' => '\\]', '|' => '\\|']);
        // Underscores are harmless in identifiers; escape only forms that can delimit emphasis.
        $value = preg_replace('/(?<![\\pL\\pN])_(?=\\S)|(?<=\\S)_(?![\\pL\\pN])/u', '\\\\_', $value) ?? $value;
        return $value;
    }

    /**
     * Keeps GFM strike delimiters literal even when an automatically created inline code span sits between them.
     *
     * @param string $markdown Fully assembled presentation output
     */
    private static function escapeStrikethroughDelimiters(string $markdown): string
    {
        $lines = [];
        foreach (explode("\n", $markdown) as $line) {
            $codeSpans = [];
            $line = preg_replace_callback('/(?<!\\\\)(`+).*?\\1(?!`)/u', static function (array $match) use (&$codeSpans): string {
                $token = "\0ELCODE" . count($codeSpans) . "\0";
                $codeSpans[$token] = $match[0];

                return $token;
            }, $line) ?? $line;
            $line = preg_replace_callback(
                '/(?<![\\\\~])(~{1,2})(?=\\S)(.*?\\S)(?<!\\\\)\\1(?!~)/u',
                static fn (array $match): string => str_replace('~', '\\~', $match[1]) . $match[2] . str_replace('~', '\\~', $match[1]),
                $line,
            ) ?? $line;
            $lines[] = $codeSpans === [] ? $line : strtr($line, $codeSpans);
        }

        return implode("\n", $lines);
    }

    private static function displayLabel(mixed $value): string
    {
        $label = is_string($value) && $value !== '' ? $value : 'Unspecified';
        $known = [
            'EVENT_DRIVEN_INTEGRATION' => 'Event-driven integration', 'HTTP_ENTRY_POINT' => 'HTTP entry point',
            'CLI_COMMAND' => 'CLI command', 'SCHEDULED_PROCESSING' => 'Scheduled processing',
            'CONFIGURATION_ACCESS' => 'Configuration access', 'DATABASE_MIGRATION' => 'Database migration',
            'DAL_INTEGRATION' => 'Data abstraction layer integration', 'PLUGIN_LIFECYCLE' => 'Plugin lifecycle',
            'SERVICE_DECORATION' => 'Service decoration', 'UNRESOLVED_DECLARATION' => 'Unresolved declaration',
            'HTTP_ROUTE' => 'HTTP route', 'EVENT_SUBSCRIBER' => 'Event subscriber', 'CONSOLE_COMMAND' => 'Console command',
            'SCHEDULED_TASK' => 'Scheduled task', 'CONFIGURATION' => 'Configuration', 'SERVICE_DECLARATION' => 'Service declaration',
            'COMMAND_METHOD' => 'Command method', 'CONTROLLER_ROUTE' => 'Controller route',
            'DAL_EXTENSION_DEFINITION' => 'Data abstraction layer extension to definition',
            'REPOSITORY_OPERATION' => 'Repository operation', 'SCHEDULED_TASK_HANDLER' => 'Scheduled task handler',
            'SUBSCRIBER_HANDLER' => 'Subscriber handler',
            'AMBIGUOUS_FUNCTION_NAME' => 'Ambiguous function name',
            'DYNAMIC_DAL_ENTITY_NAME' => 'Dynamic DAL entity name',
            'DYNAMIC_SUBSCRIBED_EVENT' => 'Dynamic event subscription',
            'UNSUPPORTED_MIGRATION_DATABASE_OPERATION' => 'Unsupported migration database operation',
            'UNSUPPORTED_XML_SERVICE_CONSTRUCTION' => 'Unsupported XML service construction',
        ];
        return self::text($known[$label] ?? ucfirst(strtolower(str_replace('_', ' ', $label))));
    }

    private static function plain(string $value): string
    {
        $value = preg_replace('/[\p{Cc}\p{Cf}]/u', ' ', $value) ?? '';
        return preg_replace('/\s+/u', ' ', $value) ?? '';
    }
}
