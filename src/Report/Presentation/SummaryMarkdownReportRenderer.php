<?php

declare(strict_types=1);

namespace ExtensionLens\Report\Presentation;

use InvalidArgumentException;

/**
 * Renders a bounded, deterministic summary from an already validated report.
 * It performs presentation-only grouping and never consults source files.
 */
final class SummaryMarkdownReportRenderer implements ReportPresentationInterface
{
    private const RECORDS_PER_GROUP = 4;
    private const CAPABILITIES_PER_CATEGORY = 2;
    private const QA_GROUP_LIMIT = 40;
    private const UNRESOLVED_LIMIT = 4;
    private const EVIDENCE_REFERENCE_LIMIT = 120;
    private const REFERENCES_PER_LINE = 8;
    private const QA_DETAIL_LIMIT = 8;
    private const DAL_FIELDS_PER_RECORD = 12;

    /** @var array<string, array<string, mixed>> */
    private array $facts = [];

    /** @var array<string, array<string, mixed>> */
    private array $evidence = [];

    /** @var array<string, string> */
    private array $factLabels = [];

    /** @var array<string, string> */
    private array $scenarioLabels = [];

    /** @var array<string, array{label: string, path: string, line: int, kind: string}> */
    private array $unresolvedLabels = [];

    private int $omittedFindings = 0;
    /** @var array<string, true> */
    private array $omittedReferenceIds = [];
    private int $invalidReferences = 0;

    /** @param array<string, mixed> $report */
    public function renderReport(array $report): string
    {
        $report = $this->normalizeMap($report);
        $version = $report['schema_version'] ?? null;
        $qa = null;
        $qaStatus = null;
        $overallStatus = null;
        if (in_array($version, ['7.0.0', '7.0.1'], true)) {
            if (!is_array($report['upstream_report'] ?? null) || !is_array($report['qa'] ?? null)) {
                throw new InvalidArgumentException('Summary presentation requires a QA report with an upstream report.');
            }
            $qa = $report['qa'];
            $qaStatus = $qa['status'] ?? null;
            $overallStatus = $report['analysis']['status'] ?? null;
            $report = $this->normalizeMap($report['upstream_report']);
            $version = $report['schema_version'] ?? null;
        }
        if (!in_array($version, ['4.0.0', '5.0.0', '5.0.1'], true)) {
            throw new InvalidArgumentException('Summary presentation supports static contracts 4.0.0, 5.0.0, 5.0.1 and QA wrappers 7.0.0–7.0.1.');
        }

        $this->facts = $this->index($report['facts'] ?? []);
        $this->evidence = $this->index($report['evidence'] ?? []);
        $this->factLabels = [];
        $this->scenarioLabels = [];
        $this->unresolvedLabels = [];
        $this->omittedFindings = 0;
        $this->omittedReferenceIds = [];
        $this->invalidReferences = 0;

        $lines = ['# ExtensionLens functional summary', '', '> Static declarations and deterministic interpretations are separated from proposed manual QA checks. Nothing here confirms runtime behavior.', '', '## Extension overview', ''];
        $metadata = $this->normalizeMap($report['platform']['plugin_metadata'] ?? []);
        $this->pair($lines, 'Package', $metadata['package_name'] ?? null, true);
        $this->pair($lines, 'Version', $metadata['declared_version'] ?? null, true);
        $this->pair($lines, 'Plugin class', $metadata['plugin_class'] ?? null, true);
        $detection = $this->normalizeMap($report['platform']['detection'] ?? []);
        $this->pair($lines, 'Platform detection', $detection['status'] ?? 'NOT_ANALYZED');
        $this->pair($lines, 'Declared dependencies', $this->pairs($metadata['dependencies'] ?? []), true);
        $this->pair($lines, 'Declared compatibility', $this->pairs($metadata['compatibility'] ?? []), true);
        $metadataRefs = $this->factRefs($this->stringList($metadata['fact_ids'] ?? []));
        if ($metadataRefs !== '') {
            $lines[] = '- Metadata sources:' . $metadataRefs;
        }
        if (($metadata['compatibility'] ?? []) !== []) {
            $lines[] = '- Declared constraints are not verified compatibility guarantees.';
        }

        $analysis = $this->normalizeMap($report['analysis'] ?? []);
        $coverage = $this->normalizeMap($report['coverage'] ?? []);
        $lines = [...$lines, '', '## Analysis coverage', ''];
        $this->pair($lines, 'Upstream analysis status', $analysis['status'] ?? 'NOT_ANALYZED');
        if ($overallStatus !== null) {
            $this->pair($lines, 'Overall QA report status', $overallStatus);
            $this->pair($lines, 'QA generation status', $qaStatus);
        }
        $this->pair($lines, 'Stage', $analysis['stage'] ?? 'unknown');
        $this->pair($lines, 'Indexed files', $coverage['indexed_files'] ?? count($report['source_index']['files'] ?? []));
        $this->pair($lines, 'Parsed PHP files', $coverage['parsed_php_files'] ?? null);
        $this->pair($lines, 'Coverage limits', $this->coverageText($coverage));

        $platform = $this->normalizeMap($report['platform'] ?? []);
        $areaCounts = $this->areaCounts($platform);
        $lines = [...$lines, '', '## Areas with declared integrations', ''];
        if ($areaCounts === []) {
            $lines[] = ($platform['selection'] ?? 'auto') === 'none'
                ? 'Platform analysis was disabled; no Shopware-specific area was analyzed.'
                : 'No supported platform integration records are available in this report.';
        } else {
            $areas = [];
            foreach ($areaCounts as $label => $count) {
                $areas[] = self::text($label) . ' (' . $count . ')';
            }
            $lines[] = '- Supported declarations were reported for: ' . implode('; ', $areas) . '.';
            if (($detection['coverage_complete'] ?? true) !== true) {
                $lines[] = '- Platform detection or source coverage is incomplete; unlisted areas cannot be treated as absent.';
            }
            foreach ($this->functionalOverviewDeclarations($platform) as $declaration) {
                $lines[] = '- ' . $declaration;
            }
        }

        $semantic = $this->normalizeMap($report['semantic'] ?? []);
        $lines = [...$lines, '', '## Functional summary', ''];
        $capabilities = $this->records($semantic['capabilities'] ?? []);
        if ($capabilities === []) {
            $lines[] = 'No deterministic semantic capabilities were included. This may mean semantic analysis was not requested or no supported grouping rule matched available findings.';
        } else {
            $lines[] = 'Deterministic interpretations group direct source facts; they do not establish business outcomes or execution.';
            $lines[] = '';
            $priorityFactIds = $this->priorityPlatformFactIds($platform);
            foreach ($this->capabilitiesByCategory($capabilities, $priorityFactIds) as $category => $items) {
                $shown = array_slice($items, 0, self::CAPABILITIES_PER_CATEGORY);
                $this->omittedFindings += max(0, count($items) - count($shown));
                $descriptions = [];
                $factIds = [];
                foreach ($shown as $item) {
                    if (is_string($item['description'] ?? null) && $item['description'] !== '') {
                        $descriptions[] = $item['description'];
                    }
                    $factIds = [...$factIds, ...$this->stringList($item['supporting_fact_ids'] ?? [])];
                }
                $descriptions = array_values(array_unique($descriptions));
                $detail = implode(' ', array_map(self::text(...), $descriptions));
                $lines[] = '- **' . self::label($category) . ':** ' . count($items) . ' observation' . (count($items) === 1 ? '' : 's')
                    . ($detail === '' ? '.' : ' — ' . $detail)
                    . $this->factRefs($factIds);
            }
            $semanticCoverage = $this->normalizeMap($semantic['coverage'] ?? []);
            if (($semanticCoverage['status'] ?? null) !== null) {
                $lines[] = '- Semantic status: ' . self::text((string) $semanticCoverage['status']) . '; ' . self::text($this->coverageText($semanticCoverage)) . '.';
            }
        }
        $this->renderRelationships($lines, $this->records($semantic['relationships'] ?? []));

        $lines = [...$lines, '', '## Integration points', ''];
        $this->renderRoutes($lines, $platform);
        $this->renderEvents($lines, $platform);
        $this->renderServices($lines, $platform);
        $this->renderCommandsAndTasks($lines, $platform);

        $lines = [...$lines, '', '## Configuration', ''];
        $configuration = $this->records($platform['configuration'] ?? []);
        $accesses = $this->records($platform['system_config_accesses'] ?? []);
        $accessedNames = [];
        foreach ($accesses as $access) {
            if (is_string($access['key'] ?? null)) {
                $parts = explode('.', $access['key']);
                $accessedNames[] = end($parts);
            }
        }
        usort($configuration, static function (array $left, array $right) use ($accessedNames): int {
            $leftName = is_string($left['name'] ?? null) ? $left['name'] : '';
            $rightName = is_string($right['name'] ?? null) ? $right['name'] : '';
            $leftAccessed = in_array($leftName, $accessedNames, true);
            $rightAccessed = in_array($rightName, $accessedNames, true);
            return (int) $rightAccessed <=> (int) $leftAccessed ?: strcmp($leftName, $rightName);
        });
        if ($configuration === [] && $accesses === []) {
            $lines[] = 'No supported configuration declarations or accesses were reported.';
        }
        $this->renderRecords($lines, 'Declared fields', $configuration, fn (array $item): string => 'Field ' . self::code($item['name'] ?? 'unnamed') . ' (' . self::text((string) ($item['type'] ?? 'type unknown')) . ')'
            . $this->labelDetails($item['labels'] ?? []) . '; default present=' . $this->yesNo($item['has_default'] ?? null) . '; default contents are omitted.' . $this->factRefs($this->factIds($item)));
        $this->renderRecords($lines, 'Detected accesses', $accesses, fn (array $item): string => self::code($item['key'] ?? 'dynamic key') . ' via ' . self::code($item['method'] ?? 'unknown method') . $this->factRefs($this->factIds($item)));

        $lines = [...$lines, '', '## Data model', ''];
        $migrations = $this->records($platform['migrations'] ?? []);
        $dal = $this->records($platform['dal'] ?? []);
        $this->renderRecords($lines, 'Migrations', $migrations, function (array $item): string {
            $operations = is_array($item['operation_categories'] ?? null) ? $item['operation_categories'] : [];
            return self::code($item['class'] ?? 'unknown migration')
                . (is_int($item['creation_timestamp'] ?? null) ? ' (timestamp ' . $item['creation_timestamp'] . ')' : '')
                . '; update=' . self::yesNo($item['has_update'] ?? null)
                . ', destructive update=' . self::yesNo($item['has_update_destructive'] ?? null)
                . ($operations === [] ? '; no database operation category was classified' : '; operation categories: ' . self::text(implode(', ', array_filter($operations, 'is_string'))))
                . $this->factRefs($this->factIds($item));
        });
        $this->renderDal($lines, $dal);

        $lifecycle = $this->records($platform['lifecycle'] ?? []);
        $lines = [...$lines, '', '## Plugin lifecycle', ''];
        $this->renderRecords($lines, 'Declared methods', $lifecycle, fn (array $item): string => self::code(($item['class'] ?? 'unknown') . '::' . ($item['method'] ?? 'unknown'))
            . $this->visibleCalls($item['visible_calls'] ?? []) . $this->factRefs($this->factIds($item)));

        if ($qa !== null) {
            $lines = [...$lines, '', '## Recommended checks', '', 'These are proposed manual checks, not executed tests or verified outcomes.', ''];
            $this->pair($lines, 'QA status', $qa['status'] ?? 'NOT_ANALYZED');
            $qaCoverage = $this->normalizeMap($qa['coverage'] ?? []);
            $this->pair($lines, 'Generated / candidates / omitted', ($qaCoverage['scenario_count'] ?? count($qa['scenarios'] ?? [])) . ' / ' . ($qaCoverage['candidate_count'] ?? 'unknown') . ' / ' . ($qaCoverage['omitted_count'] ?? 0));
            $this->pair($lines, 'QA coverage', $this->coverageText($qaCoverage));
            $this->renderQa($lines, $this->records($qa['scenarios'] ?? []));
        }

        $unresolved = $this->records($report['unresolved'] ?? []);
        $lines = [...$lines, '', '## Unknowns and limitations', ''];
        $this->pair($lines, 'Unresolved declarations', count($unresolved));
        $this->renderUnresolved($lines, $unresolved);
        foreach ($this->stringList($analysis['limitations'] ?? []) as $limitation) {
            $lines[] = '- ' . self::text($limitation);
        }
        $presentationOmitted = $this->omittedFindings;
        if ($presentationOmitted > 0) {
            $lines[] = '- Summary presentation omitted ' . $presentationOmitted . ' finding or reference item' . ($presentationOmitted === 1 ? '' : 's') . ' due to its display limits.';
        }
        $this->pair($lines, 'Presentation coverage', $presentationOmitted > 0 || $this->invalidReferences > 0 || $this->omittedReferenceIds !== [] ? 'PARTIAL' : 'COMPLETE');
        if ($this->invalidReferences > 0) {
            $lines[] = '- ' . $this->invalidReferences . ' invalid or unavailable report references were not rendered.';
        }
        $lines[] = '- Static analysis does not verify runtime registration, effective configuration, database state, compatibility, or complete business logic.';

        $lines = [...$lines, '', '## Evidence appendix', ''];
        $this->renderEvidence($lines);

        return implode("\n", $lines) . "\n";
    }

    /**
     * @param list<string> $lines
     * @param array<string, mixed> $platform
     */
    private function renderRoutes(array &$lines, array $platform): void
    {
        $routes = $this->records($platform['routes'] ?? []);
        $imports = $this->records($platform['route_imports'] ?? []);
        usort($routes, static function (array $left, array $right): int {
            $leftConcrete = is_string($left['controller'] ?? null) && is_string($left['method'] ?? null) && $left['method'] !== '';
            $rightConcrete = is_string($right['controller'] ?? null) && is_string($right['method'] ?? null) && $right['method'] !== '';
            return (int) $rightConcrete <=> (int) $leftConcrete
                ?: strcmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''))
                ?: strcmp((string) ($left['path'] ?? ''), (string) ($right['path'] ?? ''));
        });
        $lines[] = '### HTTP routes and imports';
        if ($routes === [] && $imports === []) {
            $lines[] = '- No supported route declarations or imports were reported.';
            $lines[] = '';
            return;
        }
        $this->renderRecords($lines, 'Route declarations', $routes, fn (array $item): string => $this->routeDescription($item));
        $this->renderRecords($lines, 'Route imports', $imports, fn (array $item): string => 'Resource ' . self::code($item['resource'] ?? 'unknown') . ' (' . self::text((string) ($item['type'] ?? 'unspecified')) . ')' . $this->factRefs($this->factIds($item)));
    }

    /**
     * @param list<string> $lines
     * @param array<string, mixed> $platform
     */
    private function renderEvents(array &$lines, array $platform): void
    {
        $records = $this->records($platform['subscribers'] ?? []);
        usort($records, static function (array $left, array $right): int {
            $leftResolved = count(is_array($left['subscriptions'] ?? null) ? $left['subscriptions'] : []) > 0;
            $rightResolved = count(is_array($right['subscriptions'] ?? null) ? $right['subscriptions'] : []) > 0;
            return (int) $rightResolved <=> (int) $leftResolved
                ?: strcmp((string) ($left['class'] ?? ''), (string) ($right['class'] ?? ''));
        });
        $lines[] = '### Event declarations';
        if ($records === []) {
            $lines[] = '- No supported subscriber declarations were reported.';
            $lines[] = '';
            return;
        }
        $this->renderRecords($lines, 'Subscribers and event mappings', $records, function (array $item): string {
            $mappings = [];
            foreach ($this->records($item['subscriptions'] ?? []) as $subscription) {
                $mapping = self::code($subscription['event'] ?? 'unresolved event') . ' → ' . self::code($subscription['handler'] ?? 'unresolved handler');
                if (is_int($subscription['priority'] ?? null)) {
                    $mapping .= ' (priority ' . $subscription['priority'] . ')';
                }
                $mappings[] = $mapping . $this->factRefs($this->factIds($subscription));
            }
            $summary = is_string($item['class'] ?? null) ? self::code($item['class']) : 'Subscriber';
            $summary .= $mappings === [] ? ' has no event mapping that could be statically resolved' : ' declares ' . implode('; ', $mappings);
            return $summary . '; registration declarations do not establish runtime registration.' . $this->factRefs($this->factIds($item));
        });
    }

    /**
     * @param list<string> $lines
     * @param array<string, mixed> $platform
     */
    private function renderServices(array &$lines, array $platform): void
    {
        $services = $this->records($platform['services'] ?? []);
        $lines[] = '### Services and decoration';
        if ($services === []) {
            $lines[] = '- No supported service declarations were reported.';
            $lines[] = '';
            return;
        }
        $important = [];
        $ordinary = [];
        foreach ($services as $service) {
            $kind = strtoupper((string) ($service['kind'] ?? 'SERVICE'));
            if (in_array($kind, ['ALIAS', 'FACTORY'], true) || is_string($service['decorates'] ?? null) || ($service['tags'] ?? []) !== []) {
                $important[] = $service;
            } else {
                $ordinary[] = $service;
            }
        }
        usort($important, static function (array $left, array $right): int {
            $rank = static function (array $service): int {
                if (is_string($service['decorates'] ?? null)) {
                    return 0;
                }
                foreach (is_array($service['tags'] ?? null) ? $service['tags'] : [] as $tag) {
                    if (($tag['name'] ?? null) === 'shopware.sitemap_url_provider') {
                        return 1;
                    }
                }
                return match (strtoupper((string) ($service['kind'] ?? 'SERVICE'))) {
                    'ALIAS' => 2,
                    'FACTORY' => 3,
                    default => 4,
                };
            };
            return $rank($left) <=> $rank($right) ?: strcmp((string) ($left['id'] ?? ''), (string) ($right['id'] ?? ''));
        });
        if ($ordinary !== []) {
            $ids = [];
            $formats = [];
            foreach ($ordinary as $service) {
                $ids[] = $service['id'] ?? 'service';
                $formats[] = is_string($service['source_format'] ?? null) ? $service['source_format'] : 'unknown format';
            }
            $labels = array_values(array_unique($formats));
            $lines[] = '- ' . count($ordinary) . ' additional service definition' . (count($ordinary) === 1 ? '' : 's')
                . ' are declared across ' . self::text(implode(', ', $labels)) . '; details and arguments are not expanded in this compact view.'
                . $this->factRefs(array_merge(...array_map(fn (array $item): array => $this->factIds($item), $ordinary)));
        }
        $this->renderRecords($lines, 'Aliases, factories, tags and decorators', $important, function (array $item): string {
            $kind = self::label(strtoupper((string) ($item['kind'] ?? 'SERVICE')));
            $text = $kind . ' ' . self::code($item['id'] ?? 'unknown');
            if (is_string($item['class'] ?? null) && $item['class'] !== '') {
                $text .= ' class ' . self::code($item['class']);
            }
            if (is_string($item['alias_target'] ?? null) && $item['alias_target'] !== '') {
                $text .= ' → ' . self::code($item['alias_target']);
            }
            if (is_string($item['decorates'] ?? null) && $item['decorates'] !== '') {
                $text .= ' decorates ' . self::code($item['decorates']) . '; priority ' . (is_int($item['decoration_priority'] ?? null) ? $item['decoration_priority'] : 'unknown');
            }
            $tags = [];
            foreach ($this->records($item['tags'] ?? []) as $tag) {
                if (is_string($tag['name'] ?? null)) {
                    $tags[] = $tag['name'];
                }
            }
            if ($tags !== []) {
                $text .= '; tags ' . self::text(implode(', ', array_values(array_unique($tags))));
            }
            return $text . '; autowire=' . $this->yesNo($item['autowire'] ?? null)
                . ', autoconfigure=' . $this->yesNo($item['autoconfigure'] ?? null)
                . ', abstract=' . $this->yesNo($item['abstract'] ?? null)
                . $this->factRefs($this->factIds($item));
        });
    }

    /**
     * @param list<string> $lines
     * @param array<string, mixed> $platform
     */
    private function renderCommandsAndTasks(array &$lines, array $platform): void
    {
        $commands = $this->records($platform['commands'] ?? []);
        $tasks = $this->records($platform['scheduled_tasks'] ?? []);
        $handlers = $this->records($platform['scheduled_task_handlers'] ?? []);
        $lines[] = '### Commands and scheduled processing';
        if ($commands === [] && $tasks === [] && $handlers === []) {
            $lines[] = '- No supported command or scheduled-task declarations were reported.';
            $lines[] = '';
            return;
        }
        $this->renderRecords($lines, 'Commands', $commands, fn (array $item): string => self::code($item['name'] ?? 'unnamed command')
            . (is_string($item['class'] ?? null) && is_string($item['handler'] ?? null) ? ' → ' . self::code($item['class'] . '::' . $item['handler']) : '')
            . (is_string($item['description'] ?? null) ? ': ' . self::text($item['description']) : '') . $this->factRefs($this->factIds($item)));
        $this->renderRecords($lines, 'Scheduled tasks and handlers', [...$tasks, ...$handlers], function (array $item): string {
            if (isset($item['task_class']) || isset($item['handler_class'])) {
                return 'Declared relationship ' . self::code($item['task_class'] ?? 'unknown task') . ' → ' . self::code($item['handler_class'] ?? 'unknown handler')
                    . (is_string($item['method'] ?? null) ? '::' . self::code($item['method']) : '') . '; runtime dispatch is not established.' . $this->factRefs($this->factIds($item));
            }
            return 'Task ' . self::code($item['technical_name'] ?? 'unknown task')
                . (is_int($item['default_interval_seconds'] ?? null) ? '; declared interval ' . $item['default_interval_seconds'] . ' seconds' : '')
                . '; ' . (($this->stringList($item['handler_classes'] ?? []) === [])
                    ? 'handler relationship is unresolved'
                    : 'declared handler classes ' . self::code(implode(', ', $this->stringList($item['handler_classes']))))
                . '; registration and execution are not established.' . $this->factRefs($this->factIds($item));
        });
    }

    /**
     * @param list<string> $lines
     * @param list<array<string, mixed>> $relationships
     */
    private function renderRelationships(array &$lines, array $relationships): void
    {
        $lines[] = '';
        $lines[] = '### Evidence-backed component relationships';
        if ($relationships === []) {
            $lines[] = '- No supported deterministic relationships were reported.';
            return;
        }
        $this->renderRecords($lines, 'Established declaration links', $relationships, fn (array $item): string => self::label($item['kind'] ?? 'relationship')
            . ': ' . self::code($item['from'] ?? $item['source'] ?? 'unknown component')
            . ' → ' . self::code($item['to'] ?? $item['target'] ?? 'unknown component')
            . (is_string($item['description'] ?? null) ? '; ' . self::text($item['description']) : '')
            . $this->factRefs($this->factIds($item)));
    }

    /** @param array<string, mixed> $item */
    private function routeDescription(array $item): string
    {
        $description = 'Route declaration';
        if (is_string($item['name'] ?? null)) {
            $description .= ' ' . self::code($item['name']);
        }
        if (is_string($item['path'] ?? null)) {
            $description .= ' at ' . self::code($item['path']);
        }
        if (is_array($item['methods'] ?? null) && $item['methods'] !== []) {
            $description .= ' (' . self::text(implode(', ', $this->stringList($item['methods']))) . ')';
        }
        if (is_string($item['controller'] ?? null) && is_string($item['method'] ?? null) && $item['method'] !== '') {
            $description .= ' declared on ' . self::code($item['controller'] . '::' . $item['method']);
        } elseif (($item['method'] ?? null) === null) {
            $description .= '; class defaults or handler ownership may be unresolved';
        } else {
            $description .= '; handler unresolved';
        }
        if (is_array($item['scope'] ?? null) && $item['scope'] !== []) {
            $description .= '; declared scope ' . self::text(implode(', ', $this->stringList($item['scope'])));
        }
        return $description . '; effective paths and runtime accessibility are not established.' . $this->factRefs($this->factIds($item));
    }

    /**
     * Keeps field facts independently traceable and prevents field-rich declarations from becoming unreadable single lines.
     *
     * @param list<string> $lines
     * @param list<array<string, mixed>> $records
     */
    private function renderDal(array &$lines, array $records): void
    {
        if ($records === []) {
            return;
        }
        $lines[] = '- **DAL declarations and operations:**';
        foreach (array_slice($records, 0, self::RECORDS_PER_GROUP) as $item) {
            $description = self::label($item['kind'] ?? 'DAL declaration') . ' ' . self::code($item['class'] ?? 'unknown class');
            if (is_string($item['entity_name'] ?? null)) {
                $description .= ' declares entity ' . self::code($item['entity_name']);
            }
            if (is_string($item['related_definition_class'] ?? null)) {
                $description .= ' related to ' . self::code($item['related_definition_class']);
            }
            if (($item['kind'] ?? null) === 'REPOSITORY_OPERATION') {
                $description .= '; operation ' . self::code($item['operation'] ?? 'unknown') . ' in ' . self::code(($item['class'] ?? 'unknown') . '::' . ($item['method'] ?? 'unknown'));
            }
            $lines[] = '  - ' . $description . $this->factRefs($this->directFactIds($item));
            $fields = $this->records($item['fields'] ?? []);
            foreach (array_slice($fields, 0, self::DAL_FIELDS_PER_RECORD) as $field) {
                $lines[] = '    - Field ' . self::code($field['storage_name'] ?? 'storage name unknown') . ' / ' . self::code($field['property_name'] ?? 'property unknown')
                    . ' (' . self::text((string) ($field['type'] ?? 'type unknown')) . ')' . $this->factRefs($this->factIds($field));
            }
            $omittedFields = max(0, count($fields) - self::DAL_FIELDS_PER_RECORD);
            if ($omittedFields > 0) {
                $this->omittedFindings += $omittedFields;
                $lines[] = '    - ' . $omittedFields . ' additional fields omitted by the summary presentation limit.';
            }
        }
        $omitted = max(0, count($records) - self::RECORDS_PER_GROUP);
        if ($omitted > 0) {
            $this->omittedFindings += $omitted;
            $lines[] = '  - ' . $omitted . ' additional DAL records omitted by the summary presentation limit.';
        }
    }

    /**
     * @param array<string, mixed> $record
     * @return list<string>
     */
    private function directFactIds(array $record): array
    {
        $ids = [];
        foreach (['fact_id', 'service_tag_fact_id'] as $key) {
            if (is_string($record[$key] ?? null)) {
                $ids[] = $record[$key];
            }
        }
        foreach (['fact_ids', 'handler_fact_ids', 'registration_fact_ids', 'supporting_fact_ids'] as $key) {
            $ids = [...$ids, ...$this->stringList($record[$key] ?? [])];
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param list<string> $lines
     * @param list<array<string, mixed>> $scenarios
     */
    private function renderQa(array &$lines, array $scenarios): void
    {
        if ($scenarios === []) {
            $lines[] = '- No manual QA scenarios were generated.';
            return;
        }
        $groups = [];
        foreach ($scenarios as $scenario) {
            $category = is_string($scenario['category'] ?? null) ? $scenario['category'] : 'UNSPECIFIED';
            $question = is_string($scenario['verification_question'] ?? null) ? $scenario['verification_question'] : 'Review the declaration manually.';
            $key = $this->qaObjectiveKey($category, $question);
            if (!isset($groups[$key])) {
                $groups[$key] = ['category' => $category, 'items' => [], 'scenarios' => [], 'facts' => [], 'unresolved' => []];
            }
            $groups[$key]['items'][] = $scenario;
            if (is_string($scenario['id'] ?? null)) {
                $groups[$key]['scenarios'][] = $scenario['id'];
            }
            $groups[$key]['facts'] = [...$groups[$key]['facts'], ...$this->factIds($scenario)];
            foreach ($this->records($scenario['unresolved_references'] ?? []) as $reference) {
                $locator = $reference['locator'] ?? null;
                $path = $reference['path'] ?? null;
                $line = $reference['line'] ?? null;
                $kind = $reference['kind'] ?? null;
                if (is_string($locator) && is_string($path) && is_int($line) && is_string($kind)) {
                    $groups[$key]['unresolved'][] = ['locator' => $locator, 'path' => $path, 'line' => $line, 'kind' => $kind];
                }
            }
        }
        ksort($groups, SORT_STRING);
        $shown = array_slice($groups, 0, self::QA_GROUP_LIMIT, true);
        $this->omittedFindings += max(0, count($groups) - count($shown));
        foreach ($shown as $group) {
            $category = $group['category'];
            $titles = $this->uniqueStrings($group['items'], 'title');
            $questions = $this->uniqueStrings($group['items'], 'verification_question');
            $prerequisites = $this->uniqueNestedStrings($group['items'], 'prerequisites');
            $steps = $this->uniqueNestedStrings($group['items'], 'steps');
            $limitations = $this->uniqueNestedStrings($group['items'], 'limitations');
            $unresolvedRefs = [];
            foreach ($group['unresolved'] as $reference) {
                $unresolvedRefs[] = $this->unresolvedRef($reference);
            }
            $lines[] = '- **' . self::label($category) . ' (' . count($group['items']) . ' checks):** '
                . implode('; ', array_map(self::text(...), array_slice($titles, 0, 2)))
                . (count($titles) > 2 ? '; ' . (count($titles) - 2) . ' additional titles summarized' : '')
                . $this->scenarioRefs($group['scenarios']) . $this->factRefs($group['facts'])
                . ($unresolvedRefs === [] ? '' : ' Unresolved: ' . implode(' ', array_values(array_unique($unresolvedRefs)))) . '.';
            foreach (array_chunk($questions, 3) as $questionChunk) {
                $lines[] = '  - Verification objectives: ' . implode(' | ', array_map(self::text(...), $questionChunk));
            }
            $this->renderGroupedGuidance($lines, 'Shared prerequisites', $group['items'], $prerequisites, 'prerequisites');
            $this->renderGroupedGuidance($lines, 'Shared verification steps', $group['items'], $steps, 'steps');
            $this->renderGroupedGuidance($lines, 'Known limitations', $group['items'], $limitations, 'limitations');
        }
        if (count($groups) > count($shown)) {
            $lines[] = '- ' . (count($groups) - count($shown)) . ' additional distinct QA check groups omitted by the summary presentation limit.';
        }
    }

    /**
     * @param list<string> $lines
     * @param list<array<string, mixed>> $items
     * @param list<string> $values
     */
    private function renderGroupedGuidance(array &$lines, string $label, array $items, array $values, string $key): void
    {
        if ($values === []) {
            return;
        }
        $common = [];
        foreach ($values as $value) {
            $presentEverywhere = true;
            foreach ($items as $item) {
                if (!in_array($value, $this->stringList($item[$key] ?? []), true)) {
                    $presentEverywhere = false;
                    break;
                }
            }
            if ($presentEverywhere) {
                $common[] = $value;
            }
        }
        $scenarioSpecific = array_values(array_diff($values, $common));
        $lines[] = '  - ' . self::text($label) . ': ' . implode(' | ', array_map(self::text(...), array_slice($common, 0, self::QA_DETAIL_LIMIT)));
        $omittedCommon = max(0, count($common) - self::QA_DETAIL_LIMIT);
        if ($omittedCommon > 0) {
            $this->omittedFindings += $omittedCommon;
            $lines[] = '    - ' . $omittedCommon . ' additional shared details omitted by the presentation limit.';
        }
        if ($scenarioSpecific !== []) {
            $lines[] = '    - Scenario-specific details: ' . implode(' | ', array_map(self::text(...), array_slice($scenarioSpecific, 0, self::QA_DETAIL_LIMIT)));
            $omittedSpecific = max(0, count($scenarioSpecific) - self::QA_DETAIL_LIMIT);
            if ($omittedSpecific > 0) {
                $this->omittedFindings += $omittedSpecific;
                $lines[] = '      - ' . $omittedSpecific . ' additional scenario-specific details omitted; consult the referenced QA scenarios.';
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<string>
     */
    private function uniqueStrings(array $items, string $key): array
    {
        $values = [];
        foreach ($items as $item) {
            if (is_string($item[$key] ?? null) && $item[$key] !== '') {
                $values[] = $item[$key];
            }
        }
        return array_values(array_unique($values));
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<string>
     */
    private function uniqueNestedStrings(array $items, string $key): array
    {
        $values = [];
        foreach ($items as $item) {
            $values = [...$values, ...$this->stringList($item[$key] ?? [])];
        }
        return array_values(array_unique($values));
    }

    private function qaObjectiveKey(string $category, string $question): string
    {
        $normalized = preg_replace('/\b(?:[A-Za-z_][A-Za-z0-9_]*\\\\)+[A-Za-z_][A-Za-z0-9_]*(?:::[A-Za-z_][A-Za-z0-9_]*)?/', '{component}', $question);
        return $category . "\0" . (is_string($normalized) ? $normalized : $question);
    }

    /**
     * @param list<string> $lines
     * @param list<array<string, mixed>> $unresolved
     */
    private function renderUnresolved(array &$lines, array $unresolved): void
    {
        if ($unresolved === []) {
            $lines[] = '- No unresolved declarations were reported.';
            return;
        }
        $groups = [];
        foreach ($unresolved as $item) {
            $kind = is_string($item['kind'] ?? null) ? $item['kind'] : 'UNRESOLVED';
            $groups[$kind] = ($groups[$kind] ?? 0) + 1;
        }
        ksort($groups, SORT_STRING);
        foreach ($groups as $kind => $count) {
            $lines[] = '- ' . self::label($kind) . ': ' . $count . ' unresolved declaration' . ($count === 1 ? '' : 's') . '.';
        }
        foreach (array_slice($unresolved, 0, self::UNRESOLVED_LIMIT) as $item) {
            $where = is_string($item['path'] ?? null) ? self::code($item['path']) : self::code('path unavailable');
            $line = $item['line'] ?? $item['start_line'] ?? null;
            if (is_int($line) && $line > 0) {
                $where .= ':' . $line;
            }
            $lines[] = '  - ' . $where . ' — ' . self::label($item['kind'] ?? 'UNRESOLVED') . ': ' . self::text((string) ($item['message'] ?? $item['reason'] ?? 'Resolution unavailable.'));
        }
        $this->omittedFindings += max(0, count($unresolved) - self::UNRESOLVED_LIMIT);
        if (count($unresolved) > self::UNRESOLVED_LIMIT) {
            $lines[] = '- ' . (count($unresolved) - self::UNRESOLVED_LIMIT) . ' more unresolved records are summarized by kind above.';
        }
    }

    /** @param list<string> $lines */
    private function renderEvidence(array &$lines): void
    {
        $labels = $this->factLabels;
        uasort($labels, 'strnatcmp');
        if ($labels === []) {
            $lines[] = '- No evidence references were included in the summary.';
        }
        $evidenceLines = [];
        foreach ($labels as $factId => $label) {
            $fact = $this->facts[$factId] ?? null;
            $evidenceId = is_array($fact) ? ($fact['evidence_id'] ?? null) : null;
            $evidence = is_string($evidenceId) ? ($this->evidence[$evidenceId] ?? null) : null;
            if ($fact === null || $evidence === null) {
                continue;
            }
            $path = is_string($evidence['path'] ?? null) ? self::code($evidence['path']) : self::code('path unavailable');
            $start = is_int($evidence['start_line'] ?? null) ? $evidence['start_line'] : null;
            $end = is_int($evidence['end_line'] ?? null) ? $evidence['end_line'] : $start;
            $location = $path . ($start === null ? '' : ':' . $start . ($end > $start ? '–' . $end : ''));
            $evidenceLines[] = '[' . $label . '] ' . self::code($factId) . ' / ' . self::code($evidenceId) . ' — ' . $location . '.';
        }
        foreach (array_chunk($evidenceLines, 3) as $chunk) {
            $lines[] = '- ' . implode('  ', $chunk);
        }
        if ($this->omittedReferenceIds !== []) {
            $lines[] = '- ' . count($this->omittedReferenceIds) . ' direct fact references were omitted by the summary reference limits.';
        }
        if ($this->invalidReferences > 0) {
            $lines[] = '- ' . $this->invalidReferences . ' references did not resolve to a direct fact with evidence and were omitted.';
        }
        $scenarioItems = [];
        foreach ($this->scenarioLabels as $scenarioId => $label) {
            $scenarioItems[] = '[' . $label . '] QA scenario ' . self::code($scenarioId);
        }
        if ($scenarioItems === []) {
            $lines[] = '- No QA scenario references were included in the summary.';
        }
        foreach (array_chunk($scenarioItems, 8) as $chunk) {
            $lines[] = '- ' . implode('; ', $chunk) . '; each resolves to its original report identifier.';
        }
        $unresolvedItems = [];
        foreach ($this->unresolvedLabels as $locator => $reference) {
            $unresolvedItems[] = '[' . $reference['label'] . '] ' . self::code($locator) . ' — ' . self::code($reference['path']) . ':' . $reference['line'] . ' (' . self::label($reference['kind']) . ')';
        }
        if ($unresolvedItems === []) {
            $lines[] = '- No unresolved locators were included in the summary.';
        }
        foreach (array_chunk($unresolvedItems, 4) as $chunk) {
            $lines[] = '- Unresolved locators: ' . implode('; ', $chunk) . '.';
        }
    }

    /**
     * @param list<string> $lines
     * @param list<array<string, mixed>> $records
     * @param callable(array<string, mixed>): string $formatter
     */
    private function renderRecords(array &$lines, string $label, array $records, callable $formatter): void
    {
        if ($records === []) {
            return;
        }
        $lines[] = '- **' . self::text($label) . ':**';
        foreach (array_slice($records, 0, self::RECORDS_PER_GROUP) as $record) {
            $lines[] = '  - ' . $formatter($record);
        }
        if (count($records) > self::RECORDS_PER_GROUP) {
            $omitted = count($records) - self::RECORDS_PER_GROUP;
            $this->omittedFindings += $omitted;
            $lines[] = '  - ' . $omitted . ' additional records omitted by the summary presentation limit.';
        }
    }

    /** @param array<mixed> $ids */
    private function factRefs(array $ids): string
    {
        $ids = $this->stringList($ids);
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_STRING);
        $labels = [];
        foreach ($ids as $id) {
            $fact = $this->facts[$id] ?? null;
            $evidenceId = is_array($fact) ? ($fact['evidence_id'] ?? null) : null;
            if (!is_array($fact) || !is_string($evidenceId) || !isset($this->evidence[$evidenceId])) {
                $this->invalidReferences++;
                continue;
            }
            if (!isset($this->factLabels[$id])) {
                if (count($this->factLabels) >= self::EVIDENCE_REFERENCE_LIMIT) {
                    $this->omittedReferenceIds[$id] = true;
                    continue;
                }
                $this->factLabels[$id] = 'F' . str_pad((string) (count($this->factLabels) + 1), 3, '0', STR_PAD_LEFT);
            }
            if (count($labels) < self::REFERENCES_PER_LINE) {
                $labels[] = $this->factLabels[$id];
            } else {
                $this->omittedReferenceIds[$id] = true;
            }
        }
        return $labels === [] ? '' : ' ' . implode(' ', array_map(static fn (string $label): string => '[' . $label . ']', $labels));
    }

    /** @param array<mixed> $ids */
    private function scenarioRefs(array $ids): string
    {
        $ids = $this->stringList($ids);
        $labels = [];
        foreach (array_values(array_unique($ids)) as $id) {
            if (!isset($this->scenarioLabels[$id])) {
                $this->scenarioLabels[$id] = 'Q' . str_pad((string) (count($this->scenarioLabels) + 1), 3, '0', STR_PAD_LEFT);
            }
            $labels[] = $this->scenarioLabels[$id];
        }
        return $labels === [] ? '' : ' ' . implode(' ', array_map(static fn (string $label): string => '[' . $label . ']', $labels));
    }

    /** @param array{locator: string, path: string, line: int, kind: string} $reference */
    private function unresolvedRef(array $reference): string
    {
        $locator = $reference['locator'];
        if (!isset($this->unresolvedLabels[$locator])) {
            $this->unresolvedLabels[$locator] = [
                'label' => 'U' . str_pad((string) (count($this->unresolvedLabels) + 1), 3, '0', STR_PAD_LEFT),
                'path' => $reference['path'],
                'line' => $reference['line'],
                'kind' => $reference['kind'],
            ];
        }
        return '[' . $this->unresolvedLabels[$locator]['label'] . ']';
    }

    /**
     * @param mixed $records
     * @return list<array<string, mixed>>
     */
    private function records(mixed $records): array
    {
        if (!is_array($records)) {
            return [];
        }
        return array_values(array_filter(array_map(fn (mixed $item): array => $this->normalizeMap($item), $records), static fn (array $item): bool => $item !== []));
    }

    /**
     * @param array<string, mixed> $record
     * @return list<string>
     */
    private function factIds(array $record): array
    {
        $ids = [];
        foreach (['fact_id', 'service_tag_fact_id'] as $key) {
            if (is_string($record[$key] ?? null)) {
                $ids[] = $record[$key];
            }
        }
        foreach (['fact_ids', 'handler_fact_ids', 'registration_fact_ids', 'supporting_fact_ids'] as $key) {
            $ids = [...$ids, ...$this->stringList($record[$key] ?? [])];
        }
        foreach (['subscriptions', 'registration_declarations', 'tags', 'fields'] as $key) {
            foreach ($this->records($record[$key] ?? []) as $nested) {
                $ids = [...$ids, ...$this->factIds($nested)];
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_STRING);
        return $ids;
    }

    /**
     * @param array<array-key, array<string, mixed>> $capabilities
     * @param list<string> $priorityFactIds
     * @return array<string, list<array<string, mixed>>>
     */
    private function capabilitiesByCategory(array $capabilities, array $priorityFactIds): array
    {
        $groups = [];
        foreach ($capabilities as $item) {
            $category = is_string($item['category'] ?? null) ? $item['category'] : 'UNSPECIFIED';
            $groups[$category][] = $item;
        }
        ksort($groups, SORT_STRING);
        foreach ($groups as &$items) {
            usort($items, function (array $left, array $right) use ($priorityFactIds): int {
                $score = function (array $item) use ($priorityFactIds): int {
                    $matched = array_intersect($this->stringList($item['supporting_fact_ids'] ?? []), $priorityFactIds);
                    return count($matched);
                };
                return $score($right) <=> $score($left)
                    ?: count($this->stringList($right['supporting_fact_ids'] ?? [])) <=> count($this->stringList($left['supporting_fact_ids'] ?? []))
                    ?: strcmp((string) ($left['title'] ?? ''), (string) ($right['title'] ?? ''))
                    ?: strcmp((string) ($left['id'] ?? ''), (string) ($right['id'] ?? ''));
            });
        }
        unset($items);
        return $groups;
    }

    /**
     * @param array<string, mixed> $platform
     * @return list<string>
     */
    private function functionalOverviewDeclarations(array $platform): array
    {
        $declarations = [];
        $services = $this->records($platform['services'] ?? []);
        usort($services, static fn (array $a, array $b): int => (int) is_string($b['decorates'] ?? null) <=> (int) is_string($a['decorates'] ?? null)
            ?: strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? '')));
        foreach ($services as $service) {
            if (is_string($service['decorates'] ?? null)) {
                $declarations[] = 'A service declaration says ' . self::code($service['id'] ?? 'unknown service') . ' decorates ' . self::code($service['decorates']) . $this->factRefs($this->factIds($service)) . '.';
                break;
            }
        }
        $routes = $this->records($platform['routes'] ?? []);
        usort($routes, static fn (array $a, array $b): int => (int) (is_string($b['controller'] ?? null) && is_string($b['method'] ?? null)) <=> (int) (is_string($a['controller'] ?? null) && is_string($a['method'] ?? null))
            ?: strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));
        foreach ($routes as $route) {
            if (is_string($route['controller'] ?? null) && is_string($route['method'] ?? null)) {
                $declarations[] = 'A route declaration identifies ' . self::code($route['controller'] . '::' . $route['method']) . (is_string($route['path'] ?? null) ? ' at ' . self::code($route['path']) : '') . $this->factRefs($this->factIds($route)) . '.';
                break;
            }
        }
        $subscribers = $this->records($platform['subscribers'] ?? []);
        usort($subscribers, static fn (array $a, array $b): int => count(is_array($b['subscriptions'] ?? null) ? $b['subscriptions'] : []) <=> count(is_array($a['subscriptions'] ?? null) ? $a['subscriptions'] : [])
            ?: strcmp((string) ($a['class'] ?? ''), (string) ($b['class'] ?? '')));
        foreach ($subscribers as $subscriber) {
            $subscription = $this->records($subscriber['subscriptions'] ?? [])[0] ?? null;
            if (is_array($subscription) && is_string($subscription['event'] ?? null)) {
                $declarations[] = 'A subscriber declaration maps ' . self::code($subscription['event']) . ' to ' . self::code($subscription['handler'] ?? 'unresolved handler') . $this->factRefs(array_merge($this->factIds($subscriber), $this->factIds($subscription))) . '.';
                break;
            }
        }
        foreach ($this->records($platform['system_config_accesses'] ?? []) as $access) {
            if (is_string($access['key'] ?? null)) {
                $declarations[] = 'A statically detected configuration access uses ' . self::code($access['key']) . ' via ' . self::code($access['method'] ?? 'unknown method') . $this->factRefs($this->factIds($access)) . '.';
                break;
            }
        }
        return $declarations;
    }

    /**
     * @param array<string, mixed> $platform
     * @return list<string>
     */
    private function priorityPlatformFactIds(array $platform): array
    {
        $ids = [];
        foreach (['services', 'routes', 'subscribers', 'scheduled_tasks', 'scheduled_task_handlers', 'system_config_accesses', 'migrations', 'dal', 'lifecycle'] as $key) {
            $records = $this->records($platform[$key] ?? []);
            foreach ($records as $record) {
                if ($key === 'services' && !is_string($record['decorates'] ?? null) && ($record['tags'] ?? []) === []) {
                    continue;
                }
                $ids = [...$ids, ...$this->factIds($record)];
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param array<string, mixed> $platform
     * @return array<string, int>
     */
    private function areaCounts(array $platform): array
    {
        $groups = [
            'HTTP routing' => ['routes', 'route_imports'], 'Event-driven integrations' => ['subscribers'],
            'Console commands' => ['commands'], 'Scheduled processing' => ['scheduled_tasks', 'scheduled_task_handlers'],
            'Services and decoration' => ['services'], 'Configuration' => ['configuration', 'system_config_accesses'],
            'Migrations' => ['migrations'], 'Data abstraction layer' => ['dal'], 'Plugin lifecycle' => ['lifecycle'],
        ];
        $counts = [];
        foreach ($groups as $label => $keys) {
            $count = 0;
            foreach ($keys as $key) {
                $count += count($this->records($platform[$key] ?? []));
            }
            if ($count > 0) {
                $counts[$label] = $count;
            }
        }
        return $counts;
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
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
        $rendered = $inlineCode ? self::code($value) : self::text((string) $value);
        $lines[] = '- **' . self::text($label) . ':** ' . $rendered;
    }

    /** @param array<string, mixed> $coverage */
    private function coverageText(array $coverage): string
    {
        $parts = [];
        foreach ($coverage as $key => $value) {
            if (is_scalar($value) && in_array((string) $key, ['status', 'indexed_files', 'parsed_php_files', 'parse_errors', 'limit_issues', 'platform_limit_issues', 'scenario_count', 'candidate_count', 'omitted_count', 'result_kind'], true)) {
                $parts[] = self::label((string) $key) . '=' . self::text((string) $value);
            }
        }
        return $parts === [] ? 'coverage counts unavailable' : implode(', ', $parts);
    }

    private function pairs(mixed $value): string
    {
        if (!is_array($value) || $value === []) {
            return '';
        }
        $parts = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && is_scalar($item)) {
                $parts[] = $key . ': ' . (string) $item;
            }
        }
        return implode('; ', $parts);
    }

    private function labelDetails(mixed $value): string
    {
        if (!is_array($value) || $value === []) {
            return '';
        }
        return '; labels: ' . self::text($this->pairs($value));
    }

    private function visibleCalls(mixed $value): string
    {
        $calls = $this->stringList($value);
        return $calls === [] ? '' : '; visible calls: ' . self::text(implode(', ', $calls));
    }

    private function yesNo(mixed $value): string
    {
        return is_bool($value) ? ($value ? 'yes' : 'no') : 'unknown';
    }

    private static function code(mixed $value): string
    {
        return MarkdownReportRenderer::codeForPresentation($value);
    }

    private static function text(string $value): string
    {
        return MarkdownReportRenderer::textForPresentation($value);
    }

    private static function label(mixed $value): string
    {
        return MarkdownReportRenderer::labelForPresentation($value);
    }

    /** @return array<string, array<string, mixed>> */
    private function index(mixed $records): array
    {
        $indexed = [];
        foreach ($this->records($records) as $item) {
            if (is_string($item['id'] ?? null)) {
                $indexed[$item['id']] = $item;
            }
        }
        return $indexed;
    }

    /** @return array<string, mixed> */
    private function normalizeMap(mixed $value): array
    {
        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = is_object($item) ? $this->normalizeMap($item) : (is_array($item) ? $this->normalizeMap($item) : $item);
            }
            return $normalized;
        }
        if (is_object($value)) {
            return $this->normalizeMap(get_object_vars($value));
        }
        return [];
    }
}
