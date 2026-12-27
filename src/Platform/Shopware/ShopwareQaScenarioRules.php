<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Qa\QaGenerationResult;
use ExtensionLens\Qa\QaScenario;
use ExtensionLens\Qa\QaScenarioRuleInterface;
use InvalidArgumentException;

/**
 * Maps validated report declarations to bounded manual QA recommendations.
 * It reads report data only and has no filesystem, runtime, network, or provider access.
 */
final readonly class ShopwareQaScenarioRules implements QaScenarioRuleInterface
{
    public function __construct(private int $maximumScenarios = 100)
    {
        if ($maximumScenarios < 1 || $maximumScenarios > 1000) {
            throw new InvalidArgumentException('QA scenario limit must be between 1 and 1000.');
        }
    }

    /** @param array<string, mixed> $report */
    public function generate(array $report): QaGenerationResult
    {
        $analysis = is_array($report['analysis'] ?? null) ? $report['analysis'] : [];
        $analysisStatus = $analysis['upstream_status'] ?? $analysis['status'] ?? 'NOT_ANALYZED';
        if ($analysisStatus === 'NOT_ANALYZED') {
            return new QaGenerationResult('NOT_ANALYZED', [], 0, 0, ['Upstream analysis did not produce useful source findings.'], 'ANALYSIS_NOT_PERFORMED');
        }

        $facts = [];
        foreach (is_array($report['facts'] ?? null) ? $report['facts'] : [] as $fact) {
            if (is_array($fact) && is_string($fact['id'] ?? null)) {
                $facts[$fact['id']] = $fact;
            }
        }
        $evidence = [];
        foreach (is_array($report['evidence'] ?? null) ? $report['evidence'] : [] as $item) {
            if (is_array($item) && is_string($item['id'] ?? null)) {
                $evidence[$item['id']] = $item;
            }
        }
        $candidates = [];
        $platform = is_array($report['platform'] ?? null) ? $report['platform'] : [];
        $platform = $this->attachEvidenceReferences($platform, $facts, $evidence);
        $this->addRecords($candidates, $platform['routes'] ?? [], 'HTTP_ROUTE', 'HTTP route declarations', 'A route declaration is present in the static report.', ['Verify route registration and accessibility in a staging installation.', 'Exercise only the declared path and methods with synthetic data.'], 'Is the declared route registered and reachable under the expected platform configuration?', ['Static declarations do not establish an effective route or runtime accessibility.']);
        $this->addRecords($candidates, $platform['route_imports'] ?? [], 'HTTP_ROUTE', 'Route import declarations', 'A route import declaration is present in the static report.', ['In staging, inspect the effective route import and resulting route list.'], 'Does the platform load the declared route resource as expected?', ['The imported resource is not resolved by this report.']);

        foreach (is_array($platform['subscribers'] ?? null) ? $platform['subscribers'] : [] as $subscriber) {
            if (!is_array($subscriber)) {
                continue;
            }
            $subscriptions = is_array($subscriber['subscriptions'] ?? null) ? $subscriber['subscriptions'] : [];
            if ($subscriptions === []) {
                $this->addRecord($candidates, $subscriber, 'EVENT_SUBSCRIBER', 'Event subscriber declaration', 'A subscriber implementation is declared in source.', ['Verify service registration and dispatch using a controlled staging event.'], 'Is the subscriber registered and invoked for its declared events?', ['A subscriber declaration does not establish runtime registration or dispatch.']);
                continue;
            }
            foreach ($subscriptions as $subscription) {
                if (!is_array($subscription)) {
                    continue;
                }
                $merged = $subscriber;
                $merged['fact_id'] = $subscription['fact_id'] ?? $subscriber['fact_id'] ?? null;
                $event = is_string($subscription['event'] ?? null) ? $subscription['event'] : 'the declared event';
                $handler = is_string($subscription['handler'] ?? null) ? $subscription['handler'] : null;
                $suffix = $handler === null ? '' : '::' . $handler;
                $this->addRecord($candidates, $merged, 'EVENT_SUBSCRIBER', 'Event subscription: ' . $event, 'The subscriber declares ' . $event . ($handler === null ? '.' : ' on handler ' . ($subscriber['class'] ?? 'subscriber') . $suffix . '.'), ['In staging, dispatch or trigger the declared event with synthetic data and observe the declared handler boundary.'], 'Does the declared handler receive the event when the platform dispatches ' . $event . '?', ['Static subscription does not establish runtime dispatch or handler effects.']);
            }
        }
        $this->addRecords($candidates, $platform['commands'] ?? [], 'CONSOLE_COMMAND', 'Console command declarations', 'A console command declaration is present in source.', ['Use a disposable or staging installation and synthetic data.', 'Inspect command registration before invoking it; avoid production side effects.'], 'Is the command registered with its declared name and handler?', ['The report does not execute the command or establish its runtime effects.']);
        $this->addRecords($candidates, $platform['scheduled_tasks'] ?? [], 'SCHEDULED_TASK', 'Scheduled task declarations', 'A scheduled task declaration is present in source.', ['Use staging with a controlled scheduler and synthetic data.', 'Verify registration, interval configuration, and handler dispatch without enabling production scheduling.'], 'Does the platform register the declared task and dispatch its supported handler?', ['A declaration does not establish that the task is scheduled or executed.']);
        $this->addRecords($candidates, $platform['scheduled_task_handlers'] ?? [], 'SCHEDULED_TASK', 'Scheduled task handler declarations', 'A task-to-handler declaration is present in source.', ['Use staging with a controlled scheduler and synthetic data.'], 'Does the task dispatch to the declared handler method?', ['Static wiring does not establish runtime dispatch.']);
        $this->addRecords($candidates, $platform['configuration'] ?? [], 'CONFIGURATION', 'Configuration field declarations', 'A configuration field is declared in source.', ['In staging, inspect the field and change its value using non-sensitive synthetic settings.'], 'Is the declared field available and does changing it affect the statically identified access path?', ['Declared fields do not establish effective runtime values or behavior.']);
        $this->addRecords($candidates, $platform['system_config_accesses'] ?? [], 'CONFIGURATION', 'System configuration access', 'A literal SystemConfigService access is present in source.', ['In staging, compare behavior under controlled values without assuming a default.'], 'Does the application read the declared configuration key through the expected path?', ['Static access does not establish the stored value or a behavior outcome.']);
        $this->addRecords($candidates, $platform['migrations'] ?? [], 'DATABASE_MIGRATION', 'Database migration declarations', 'A migration class and lifecycle methods are declared in source.', ['Use a disposable database and backup-free synthetic data only.', 'Inspect migration state before and after a controlled test; never run destructive migration checks in production.'], 'Does the migration behave as expected against a disposable database?', ['The report does not inspect database state or execute migration code.']);
        $this->addRecords($candidates, $platform['dal'] ?? [], 'DAL_INTEGRATION', 'DAL declarations', 'A DAL definition, extension, field, or repository operation is declared in source.', ['Use a disposable or staging installation with synthetic records.'], 'Do the declared fields and repository operations behave as expected for synthetic records?', ['The report does not reconstruct the complete DAL schema or observe data state.']);
        $this->addRecords($candidates, $platform['lifecycle'] ?? [], 'PLUGIN_LIFECYCLE', 'Plugin lifecycle declarations', 'A plugin lifecycle method is declared in source.', ['Use a disposable installation only; lifecycle operations may alter persistent state.'], 'Does the lifecycle hook complete with the expected state in a disposable installation?', ['A method declaration does not establish that the lifecycle action has run.']);
        $this->addRecords($candidates, $platform['services'] ?? [], 'SERVICE_DECLARATION', 'Service declaration', 'A service, alias, or decoration declaration is present in source.', ['In staging, inspect effective container registration and alias/decorator resolution.'], 'Does the effective container resolve the declared service relationship as intended?', ['The report preserves declarations and does not resolve effective container configuration.']);

        foreach (is_array($report['unresolved'] ?? null) ? $report['unresolved'] : [] as $position => $unresolved) {
            if (!is_array($unresolved) || !is_string($unresolved['kind'] ?? null) || !is_string($unresolved['path'] ?? null) || !is_int($unresolved['line'] ?? null)) {
                continue;
            }
            $locator = 'unresolved-' . substr(hash('sha256', json_encode([$position, $unresolved], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)), 0, 24);
            $reference = [['locator' => $locator, 'kind' => $unresolved['kind'], 'path' => $unresolved['path'], 'line' => $unresolved['line']]];
            $candidates[] = $this->scenario('UNRESOLVED_DECLARATION', 'Investigate unresolved ' . $unresolved['kind'], 'The report could not establish the meaning of this declaration: ' . (is_string($unresolved['reason'] ?? null) ? $unresolved['reason'] : 'details unavailable') . '.', ['Review the referenced source location manually in a development or staging checkout.'], ['Identify the declaration and determine whether it affects registration, configuration, or execution.', 'Add a focused manual check only after its meaning is understood.'], 'What behavior, if any, does this unresolved declaration affect?', ['The static analyzer did not resolve this declaration; no behavior is asserted.'], [], [], $reference);
        }

        usort($candidates, static fn (QaScenario $a, QaScenario $b): int => [$a->category, $a->title, $a->id] <=> [$b->category, $b->title, $b->id]);
        $unique = [];
        foreach ($candidates as $scenario) {
            $unique[$scenario->id] = $scenario;
        }
        $candidates = array_values($unique);
        $count = count($candidates);
        $selected = array_slice($candidates, 0, $this->maximumScenarios);
        $omitted = max(0, $count - count($selected));
        $limitations = [];
        if ($analysisStatus === 'PARTIAL') {
            $limitations[] = 'Upstream analysis is PARTIAL; findings outside its supported coverage may be absent.';
        }
        if ($omitted > 0) {
            $limitations[] = 'The configured deterministic scenario limit omitted ' . $omitted . ' candidate scenario(s).';
        }
        if ($selected === []) {
            $limitations[] = 'No supported QA rules produced a recommendation from available declarations.';
        }
        $status = $analysisStatus === 'PARTIAL' || $omitted > 0 ? 'PARTIAL' : 'COMPLETE';
        $inputCount = 0;
        foreach (['routes', 'route_imports', 'subscribers', 'commands', 'scheduled_tasks', 'scheduled_task_handlers', 'configuration', 'system_config_accesses', 'migrations', 'dal', 'lifecycle', 'services'] as $key) {
            $inputCount += is_array($platform[$key] ?? null) ? count($platform[$key]) : 0;
        }
        $inputCount += is_array($report['unresolved'] ?? null) ? count($report['unresolved']) : 0;
        $resultKind = $count > 0 ? 'SCENARIOS_GENERATED' : ($inputCount > 0 ? 'NO_SUPPORTED_RULES_FOR_AVAILABLE_FINDINGS' : 'NO_SUPPORTED_FINDINGS');
        return new QaGenerationResult($status, $selected, $count, $omitted, $limitations, $resultKind);
    }

    /**
     * @param list<QaScenario> $candidates
     * @param mixed $records
     * @param list<string> $steps
     * @param list<string> $limitations
     */
    private function addRecords(array &$candidates, mixed $records, string $category, string $title, string $reason, array $steps, string $question, array $limitations): void
    {
        if (!is_array($records)) {
            return;
        }
        foreach ($records as $record) {
            if (is_array($record)) {
                $this->addRecord($candidates, $record, $category, $title, $reason, $steps, $question, $limitations);
            }
        }
    }

    /**
     * @param list<QaScenario> $candidates
     * @param array<string, mixed> $record
     * @param list<string> $steps
     * @param list<string> $limitations
     */
    private function addRecord(array &$candidates, array $record, string $category, string $title, string $reason, array $steps, string $question, array $limitations): void
    {
        $facts = [];
        foreach (['fact_id', 'service_tag_fact_id'] as $key) {
            if (is_string($record[$key] ?? null)) {
                $facts[] = $record[$key];
            }
        }
        foreach (['handler_fact_ids'] as $key) {
            if (is_array($record[$key] ?? null)) {
                foreach ($record[$key] as $id) {
                    if (is_string($id)) {
                        $facts[] = $id;
                    }
                }
            }
        }
        foreach (['subscriptions', 'fields', 'tags'] as $key) {
            if (is_array($record[$key] ?? null)) {
                foreach ($record[$key] as $child) {
                    if (is_array($child) && is_string($child['fact_id'] ?? null)) {
                        $facts[] = $child['fact_id'];
                    }
                }
            }
        }
        $facts = array_values(array_unique($facts));
        if ($facts === []) {
            return;
        }
        $evidenceRefs = $this->normalizeEvidenceRefs($record['_evidence_refs'] ?? null);
        if ($evidenceRefs === []) {
            return;
        }
        $display = $title;
        foreach (['name', 'technical_name', 'event', 'id', 'class', 'task_class', 'entity_name', 'method', 'key', 'decorates', 'alias_target'] as $key) {
            if (is_string($record[$key] ?? null) && $record[$key] !== '') {
                $display .= ': ' . $record[$key];
                break;
            }
        }
        $summary = $this->observedSummary($record);
        if ($summary !== '') {
            $reason .= ' Statically reported details: ' . $summary . '.';
        }
        $candidates[] = $this->scenario($category, $display, $reason, ['Use a staging or disposable environment and synthetic data where applicable.'], $steps, $question, $limitations, $facts, $evidenceRefs);
    }

    /** @param array<string, mixed> $record */
    private function observedSummary(array $record): string
    {
        $parts = [];
        foreach (['path', 'name', 'methods', 'scope', 'event', 'handler', 'technical_name', 'default_interval_seconds', 'key', 'method', 'creation_timestamp', 'operation_categories', 'entity_name', 'kind', 'storage_name', 'property_name', 'decorates', 'alias_target', 'source_format'] as $key) {
            $value = $record[$key] ?? null;
            if (is_string($value) && $value !== '') {
                $parts[] = $key . '=' . $value;
            } elseif (is_int($value)) {
                $parts[] = $key . '=' . $value;
            } elseif (is_array($value) && $value !== [] && count($value) <= 8 && array_is_list($value)) {
                $strings = array_values(array_filter($value, 'is_string'));
                if ($strings !== []) {
                    $parts[] = $key . '=' . implode(',', $strings);
                }
            }
        }
        foreach (['abstract', 'autowire', 'autoconfigure'] as $key) {
            if (is_bool($record[$key] ?? null)) {
                $parts[] = $key . '=' . ($record[$key] ? 'true' : 'false');
            }
        }
        if (is_string($record['class'] ?? null)) {
            $parts[] = 'class=' . $record['class'];
        }
        if (is_string($record['task_class'] ?? null)) {
            $parts[] = 'task_class=' . $record['task_class'];
        }
        if (is_string($record['entity_name'] ?? null)) {
            $parts[] = 'entity_name=' . $record['entity_name'];
        }
        if (is_array($record['handler_classes'] ?? null) && $record['handler_classes'] !== []) {
            $parts[] = 'handler_classes=' . implode(',', array_filter($record['handler_classes'], 'is_string'));
        }
        return implode('; ', array_unique($parts));
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, array<string, mixed>> $facts
     * @param array<string, array<string, mixed>> $evidence
     *
     * @return array<string, mixed>
     */
    private function attachEvidenceReferences(array $value, array $facts, array $evidence): array
    {
        foreach ($value as $key => $child) {
            if (is_array($child)) {
                $value[$key] = $this->attachEvidenceReferences($child, $facts, $evidence);
            }
        }
        $factIds = [];
        if (is_string($value['fact_id'] ?? null)) {
            $factIds[] = $value['fact_id'];
        }
        if (is_string($value['service_tag_fact_id'] ?? null)) {
            $factIds[] = $value['service_tag_fact_id'];
        }
        foreach (is_array($value['handler_fact_ids'] ?? null) ? $value['handler_fact_ids'] : [] as $id) {
            if (is_string($id)) {
                $factIds[] = $id;
            }
        }
        foreach (['subscriptions', 'fields', 'tags'] as $key) {
            foreach (is_array($value[$key] ?? null) ? $value[$key] : [] as $child) {
                if (is_array($child) && is_string($child['fact_id'] ?? null)) {
                    $factIds[] = $child['fact_id'];
                }
            }
        }
        $references = [];
        foreach (array_unique($factIds) as $factId) {
            $fact = $facts[$factId] ?? null;
            $item = is_array($fact) ? ($evidence[$fact['evidence_id'] ?? ''] ?? null) : null;
            if (is_array($item) && is_string($item['id'] ?? null) && is_string($item['path'] ?? null) && is_int($item['start_line'] ?? null) && is_int($item['end_line'] ?? null)) {
                $references[$item['id']] = ['evidence_id' => $item['id'], 'path' => $item['path'], 'start_line' => $item['start_line'], 'end_line' => $item['end_line']];
            }
        }
        if ($references !== []) {
            $value['_evidence_refs'] = array_values($references);
        }
        return $value;
    }

    /**
     * @param mixed $references
     *
     * @return list<array{evidence_id: string, path: string, start_line: int, end_line: int}>
     */
    private function normalizeEvidenceRefs(mixed $references): array
    {
        if (!is_array($references)) {
            return [];
        }
        $normalized = [];
        foreach ($references as $reference) {
            if (is_array($reference)
                && is_string($reference['evidence_id'] ?? null)
                && is_string($reference['path'] ?? null)
                && is_int($reference['start_line'] ?? null)
                && is_int($reference['end_line'] ?? null)) {
                $normalized[] = [
                    'evidence_id' => $reference['evidence_id'],
                    'path' => $reference['path'],
                    'start_line' => $reference['start_line'],
                    'end_line' => $reference['end_line'],
                ];
            }
        }
        return $normalized;
    }

    /**
     * @param list<string> $prerequisites
     * @param list<string> $steps
     * @param list<string> $limitations
     * @param list<string> $factIds
     * @param list<array{evidence_id: string, path: string, start_line: int, end_line: int}> $evidence
     * @param list<array{locator: string, kind: string, path: string, line: int}> $unresolved
     */
    private function scenario(string $category, string $title, string $reason, array $prerequisites, array $steps, string $question, array $limitations, array $factIds, array $evidence, array $unresolved = []): QaScenario
    {
        $seed = json_encode([$category, $title, $factIds, $evidence, $unresolved], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return new QaScenario('qa-' . substr(hash('sha256', $seed), 0, 32), $category, $title, $reason, $prerequisites, $steps, $question, $limitations, $factIds, $evidence, $unresolved);
    }
}
