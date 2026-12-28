<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Qa\QaGenerationResult;
use ExtensionLens\Qa\QaScenario;
use ExtensionLens\Qa\QaScenarioRuleInterface;
use InvalidArgumentException;

/**
 * Maps validated Shopware declarations to bounded manual QA recommendations.
 * It reads report data only and has no filesystem, runtime, network, or provider access.
 */
final readonly class ShopwareQaScenarioRules implements QaScenarioRuleInterface
{
    private const MAX_INTERMEDIATE_SCENARIOS = 1000;
    private const MAX_DEDUPLICATION_KEYS = 10000;
    private const MAX_REFERENCES = 100;
    private const MAX_UNRESOLVED_REFERENCES = 20;

    /**
     * Stable presentation and selection order. This is a deterministic tie-breaker,
     * not a severity, security, business-risk, or upgrade-risk ranking.
     *
     * @var list<string>
     */
    private const CATEGORY_ORDER = [
        'HTTP_ROUTE',
        'EVENT_SUBSCRIBER',
        'CONSOLE_COMMAND',
        'SCHEDULED_TASK',
        'CONFIGURATION',
        'DATABASE_MIGRATION',
        'DAL_INTEGRATION',
        'PLUGIN_LIFECYCLE',
        'SERVICE_DECLARATION',
        'UNRESOLVED_DECLARATION',
    ];

    public function __construct(private int $maximumScenarios = 100)
    {
        if ($maximumScenarios < 1 || $maximumScenarios > self::MAX_INTERMEDIATE_SCENARIOS) {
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

        $facts = $this->index($report['facts'] ?? []);
        $evidence = $this->index($report['evidence'] ?? []);
        $platform = is_array($report['platform'] ?? null) ? $report['platform'] : [];
        /** @var list<QaScenario> $candidates */
        $candidates = [];
        /** @var array<string, true> $seen */
        $seen = [];
        $overflow = 0;
        $candidateRecords = 0;

        // A PHP class-level route declaration contributes defaults/prefixes, not an endpoint.
        foreach ($this->records($platform['routes'] ?? []) as $route) {
            if ($this->isClassRouteDefaults($route, $facts, $evidence)) {
                continue;
            }
            $hasHandler = is_string($route['controller'] ?? null) && is_string($route['method'] ?? null);
            $isXml = $this->recordSourceHasExtension($route, $facts, $evidence, 'xml');
            $name = $this->firstString($route, ['name']) ?? 'unnamed route declaration';
            $path = $this->firstString($route, ['path']);
            $methods = is_array($route['methods'] ?? null) ? array_values(array_filter($route['methods'], 'is_string')) : [];
            $description = 'A method-level or XML route declaration';
            $details = [];
            if ($path !== null) {
                $details[] = 'path ' . $path;
            }
            if ($methods !== []) {
                $details[] = 'methods ' . implode(', ', $methods);
            }
            if ($details !== []) {
                $description .= ' records ' . implode('; ', $details);
            }
            $description .= '.';
            $handler = $hasHandler ? $route['controller'] . '::' . $route['method'] : null;
            $question = $hasHandler
                ? 'Does the declared route resolve to ' . $handler . ' with the recorded route metadata in the test installation?'
                : 'What controller and handler, if any, does this route declaration resolve to in the test installation?';
            $steps = $hasHandler
                ? ['In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration.', 'After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.']
                : ['In an isolated test installation, inspect how the route declaration or imported resource resolves in the effective route registry.', 'After reviewing any resolved handler and its side effects, send synthetic requests only to exact registry-confirmed paths and HTTP methods; do not infer an endpoint from this declaration.'];
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $route, $facts, $evidence, 'HTTP_ROUTE', ($isXml ? 'XML route: ' : 'Route: ') . $name, $description, ['Use an isolated test installation with synthetic requests; review handler side effects before sending any request.'], $steps, $question, ['A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.']);
        }
        foreach ($this->records($platform['route_imports'] ?? []) as $import) {
            $resource = $this->firstString($import, ['resource', 'path', 'type']) ?? 'resource unresolved';
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $import, $facts, $evidence, 'HTTP_ROUTE', 'Route import: ' . $resource, 'A route import declaration references ' . $resource . '.', ['Use an isolated test installation with synthetic data.'], ['Inspect whether the resource is loaded and inspect the effective route registry for its resolved entries.', 'After reviewing each resolved handler and its side effects, send requests only to exact registry-confirmed paths and HTTP methods; do not derive request targets from the import declaration.'], 'Does the effective route registry contain entries originating from this resource, and which paths and methods does it confirm?', ['Resource expansion and effective route registration are not established by this static declaration.']);
        }

        foreach ($this->records($platform['subscribers'] ?? []) as $subscriber) {
            $subscriptions = $this->records($subscriber['subscriptions'] ?? []);
            if ($subscriptions === []) {
                $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $subscriber, $facts, $evidence, 'EVENT_SUBSCRIBER', 'Subscriber declaration: ' . ($this->firstString($subscriber, ['class']) ?? 'class unresolved'), 'A subscriber implementation is declared without a statically resolved event mapping.', ['Use an isolated test installation and synthetic data.'], ['Review any identified handler and its side effects before dispatching a controlled event.', 'Inspect service registration and determine whether an event mapping is declared before triggering behavior.'], 'Which event mapping, if any, is effective for this subscriber?', ['No event or handler is inferred from unresolved subscriber declarations.']);
                continue;
            }
            foreach ($subscriptions as $subscription) {
                // Include only this subscription plus the subscriber's own declaration fact.
                $subscription['fact_id'] ??= null;
                $subscription['_subscriber_fact_id'] = $subscriber['fact_id'] ?? null;
                $event = $this->firstString($subscription, ['event']) ?? 'event unresolved';
                $handler = $this->firstString($subscription, ['handler']);
                $who = $this->firstString($subscriber, ['class']) ?? 'subscriber unresolved';
                $who .= $handler === null ? '' : '::' . $handler;
                $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $subscription, $facts, $evidence, 'EVENT_SUBSCRIBER', 'Event subscription: ' . $event, 'The declared subscriber ' . $who . ' is associated with ' . $event . '.', ['Use an isolated test installation with a controlled event and synthetic data.'], ['Review the declared handler and its side effects before dispatching the event.', 'Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.'], 'Does the test installation dispatch this event to the declared handler?', ['The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.']);
            }
        }

        $this->simpleRecords($candidates, $seen, $overflow, $candidateRecords, $platform['commands'] ?? [], $facts, $evidence, 'CONSOLE_COMMAND', ['name', 'command_name', 'class'], 'Console command', 'A console command declaration is present.', ['Use a disposable or staging installation with synthetic data; inspect the command before invoking it.', 'Do not invoke unreviewed commands in production.'], ['Inspect registration, declared name, and supported handler information.', 'Only run the command in an isolated environment after reviewing all external and destructive effects.'], 'Is the declared command registered with its stated name and supported handler?', 'The report does not execute the command or establish its runtime effects.');
        foreach ($this->records($platform['scheduled_tasks'] ?? []) as $task) {
            $handlers = $this->scheduledHandlerDetails($task, $platform['scheduled_task_handlers'] ?? []);
            $taskName = $this->firstString($task, ['technical_name', 'task_class', 'class']) ?? 'declaration';
            $detail = 'A scheduled task ' . $taskName . ' is declared.';
            if (is_int($task['default_interval_seconds'] ?? null)) {
                $detail .= ' Declared default interval: ' . $task['default_interval_seconds'] . ' seconds.';
            }
            if ($handlers !== []) {
                $detail .= ' Statically related handler(s): ' . implode(', ', $handlers) . '.';
            }
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $task, $facts, $evidence, 'SCHEDULED_TASK', 'Scheduled task: ' . $taskName, $detail, ['Use a disposable isolated test installation with a controlled scheduler and synthetic data; keep production scheduling disabled.'], ['Inspect the declared task name and interval, then verify the statically related handler declaration.', 'Only after reviewing handler side effects, test one controlled dispatch in the isolated installation.'], 'Does the isolated installation register this task and dispatch it to the statically related handler?', ['Declared task-to-handler wiring does not establish runtime scheduling or dispatch.']);
        }
        foreach ($this->records($platform['scheduled_task_handlers'] ?? []) as $handler) {
            $taskClass = $this->firstString($handler, ['task_class']) ?? 'task unresolved';
            $handlerClass = $this->firstString($handler, ['handler_class', 'class']) ?? 'handler unresolved';
            $method = $this->firstString($handler, ['method']);
            $target = $handlerClass . ($method === null ? '' : '::' . $method . '()');
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $handler, $facts, $evidence, 'SCHEDULED_TASK', 'Scheduled task handler: ' . $target, 'A handler declaration associates task ' . $taskClass . ' with ' . $target . '.', ['Use a disposable isolated test installation with a controlled scheduler and synthetic data; keep production scheduling disabled.'], ['Review the handler method and its side effects before any controlled dispatch.', 'Inspect the declared task-to-handler wiring; do not treat static wiring as proof of runtime dispatch.'], 'Does the isolated installation dispatch the declared task to ' . $target . ' after its effects have been reviewed?', ['The handler declaration does not establish runtime registration, scheduling, dispatch, or effects.']);
        }

        foreach ($this->records($platform['configuration'] ?? []) as $field) {
            $name = $this->firstString($field, ['name', 'key']) ?? 'configuration field';
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $field, $facts, $evidence, 'CONFIGURATION', 'Configuration field: ' . $name, 'A configuration field named ' . $name . ' is declared.', ['Use staging and a non-sensitive synthetic setting; do not assume a default value.'], ['Inspect whether the field is available in the test installation.', 'Review source-supported accesses separately before testing any value-dependent behavior.'], 'Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?', ['A field declaration alone does not establish a relationship to an access path, stored value, or behavior.']);
        }
        foreach ($this->records($platform['system_config_accesses'] ?? []) as $access) {
            $key = $this->firstString($access, ['key', 'domain']) ?? 'dynamic key or domain';
            $method = $this->firstString($access, ['method']) ?? 'supported access method';
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $access, $facts, $evidence, 'CONFIGURATION', 'System configuration access: ' . $key, 'Source contains a statically identified ' . $method . ' access for ' . $key . '.', ['Use staging and controlled non-sensitive synthetic values without assuming defaults.'], ['Inspect the access path and its callers before changing a setting.', 'Compare observations under controlled values only when the relationship is established by separate source evidence.'], 'What behavior is associated with this access path under controlled test values?', ['A literal access does not establish the stored value or a behavior outcome.']);
        }

        foreach ($this->records($platform['migrations'] ?? []) as $migration) {
            $operations = is_array($migration['operation_categories'] ?? null) ? array_values(array_filter($migration['operation_categories'], 'is_string')) : [];
            $detail = $operations === [] ? 'No supported database operation category was extracted.' : 'Visible operation categories: ' . implode(', ', $operations) . '.';
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $migration, $facts, $evidence, 'DATABASE_MIGRATION', 'Migration: ' . ($this->firstString($migration, ['class', 'creation_timestamp']) ?? 'declaration'), 'A migration declaration is present. ' . $detail, ['Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.', 'Never run destructive or unreviewed migration checks against production.'], ['Inspect the migration identifier and supported operation categories.', 'In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.'], 'What schema and migration-state changes, if any, occur in the disposable test database?', ['Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.']);
        }

        foreach ($this->records($platform['dal'] ?? []) as $dal) {
            $kind = $this->firstString($dal, ['kind', 'record_type']) ?? 'DAL declaration';
            $detail = $this->dalSummary($dal);
            $subject = $this->firstString($dal, ['entity_name', 'class', 'declaring_class', 'method']) ?? 'declaration';
            $instruction = match ($kind) {
                'ENTITY_DEFINITION' => 'Inspect the declared entity definition and verify only its reported fields with synthetic records in an isolated installation.',
                'ENTITY_EXTENSION' => 'Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.',
                'REPOSITORY_OPERATION' => 'Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.',
                default => 'Inspect this DAL declaration and verify only the fields or operation identified by source evidence using synthetic records in isolation.',
            };
            $question = match ($kind) {
                'ENTITY_DEFINITION' => 'Does the isolated installation expose the declared entity and reported fields as expected by its effective DAL definition?',
                'ENTITY_EXTENSION' => 'Does the effective DAL definition include the declared extension relationship?',
                'REPOSITORY_OPERATION' => 'What result does the declared repository operation produce for a controlled synthetic record?',
                default => 'What does the supported DAL declaration establish for a controlled synthetic record?',
            };
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $dal, $facts, $evidence, 'DAL_INTEGRATION', $kind . ': ' . $subject, 'A ' . $kind . ' declaration is present.' . ($detail === '' ? '' : ' Statically reported details: ' . $detail . '.'), ['Use an isolated disposable or staging installation with synthetic records; do not change production data.'], [$instruction], $question, ['Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.']);
        }

        foreach ($this->records($platform['lifecycle'] ?? []) as $lifecycle) {
            $method = $this->firstString($lifecycle, ['method']) ?? 'lifecycle method';
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $lifecycle, $facts, $evidence, 'PLUGIN_LIFECYCLE', 'Lifecycle method: ' . $method, 'A plugin lifecycle method ' . $method . ' is declared.', ['Use a disposable installation only; lifecycle operations can alter persistent state.', 'Review all calls and external effects before triggering the lifecycle action.'], ['Inspect the method and its directly visible calls.', 'In a disposable installation, observe the lifecycle transition only after a reviewer approves the action.'], 'What state changes, if any, occur during this lifecycle transition in the disposable installation?', ['The declaration does not establish that the lifecycle action runs or what state it produces.']);
        }

        foreach ($this->records($platform['services'] ?? []) as $service) {
            $kind = $this->firstString($service, ['kind', 'type']) ?? 'service declaration';
            $detail = $this->serviceSummary($service);
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $service, $facts, $evidence, 'SERVICE_DECLARATION', ucfirst($kind) . ': ' . ($this->firstString($service, ['id', 'class', 'alias_target', 'decorates']) ?? 'identifier unresolved'), 'A ' . $kind . ' declaration is present.' . ($detail === '' ? '' : ' Statically reported details: ' . $detail . '.'), ['Inspect the effective container only in a staging installation; do not change production service wiring.'], ['Review the declaration, source format, and any alias or decoration target.', 'Compare the effective test container with the source declaration without assuming override order.'], 'How does the test container resolve this declared service relationship?', ['Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.']);
        }

        foreach ($this->records($report['unresolved'] ?? []) as $position => $unresolved) {
            if (!is_string($unresolved['kind'] ?? null) || !is_string($unresolved['path'] ?? null) || !is_int($unresolved['line'] ?? null)) {
                continue;
            }
            $locator = $this->unresolvedLocator($position, $unresolved);
            $reference = [['locator' => $locator, 'kind' => $unresolved['kind'], 'path' => $unresolved['path'], 'line' => $unresolved['line']]];
            $this->addCandidate($candidates, $seen, $overflow, $candidateRecords, $this->scenario(
                'UNRESOLVED_DECLARATION',
                'Investigate unresolved ' . $unresolved['kind'],
                'The report could not establish this declaration: ' . (is_string($unresolved['reason'] ?? null) ? $unresolved['reason'] : 'details unavailable') . '.',
                ['Review the referenced source location in a development or staging checkout.'],
                ['Identify the declaration and determine whether it affects registration, configuration, or execution.', 'Define any further manual check only after its meaning and side effects are understood.'],
                'What behavior, if any, does this unresolved declaration affect?',
                ['The static analyzer did not resolve this declaration; no behavior is asserted.'],
                [],
                [],
                $reference,
            ));
        }

        $selected = $this->selectCandidates($candidates, $this->maximumScenarios);
        $omitted = $overflow + count($candidates) - count($selected);
        $candidateCount = count($candidates) + $overflow;
        $limitations = [];
        if ($analysisStatus === 'PARTIAL') {
            $limitations[] = 'Upstream analysis is PARTIAL; findings outside its supported coverage may be absent.';
        }
        if ($omitted > 0) {
            $limitations[] = 'Evidence validation or deterministic output bounds omitted ' . $omitted . ' candidate scenario(s); omitted declarations are not represented as scenarios.';
        }
        if ($overflow > 0) {
            $limitations[] = 'Candidate processing reached an evidence/reference or intermediate output bound; affected declarations were counted as omitted.';
        }
        if (count($seen) >= self::MAX_DEDUPLICATION_KEYS) {
            $limitations[] = 'Candidate identity tracking reached its fixed 10000-key bound; counts beyond this boundary may include duplicate declarations.';
        }
        if ($selected === []) {
            $limitations[] = 'No supported QA rules produced a recommendation from available declarations.';
        }
        $status = $analysisStatus === 'PARTIAL' || $omitted > 0 ? 'PARTIAL' : 'COMPLETE';
        $inputCount = $this->platformInputCount($platform) + count($this->records($report['unresolved'] ?? []));
        $resultKind = $selected !== []
            ? 'SCENARIOS_GENERATED'
            : ($candidateCount > 0 ? 'SCENARIOS_OMITTED_BY_LIMIT' : ($inputCount > 0 ? 'NO_SUPPORTED_RULES_FOR_AVAILABLE_FINDINGS' : 'NO_SUPPORTED_FINDINGS'));
        return new QaGenerationResult($status, $selected, $candidateCount, $omitted, $limitations, $resultKind);
    }

    /**
     * @param mixed $value
     * @return array<array-key, array<string, mixed>>
     */
    private function records(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $records = [];
        foreach ($value as $key => $record) {
            if (is_array($record)) {
                $records[$key] = $record;
            }
        }
        return $records;
    }

    /**
     * @param list<QaScenario> $candidates
     * @param array<string, true> $seen
     * @param mixed $records
     * @param array<string, array<string, mixed>> $facts
     * @param array<string, array<string, mixed>> $evidence
     * @param list<string> $keys
     * @param list<string> $prerequisites
     * @param list<string> $steps
     */
    private function simpleRecords(array &$candidates, array &$seen, int &$overflow, int &$candidateRecords, mixed $records, array $facts, array $evidence, string $category, array $keys, string $title, string $reason, array $prerequisites, array $steps, string $question, string $limitation): void
    {
        foreach ($this->records($records) as $record) {
            $label = $this->firstString($record, $keys) ?? 'declaration';
            $this->addRecord($candidates, $seen, $overflow, $candidateRecords, $record, $facts, $evidence, $category, $title . ': ' . $label, $reason, $prerequisites, $steps, $question, [$limitation]);
        }
    }

    /**
     * @param list<QaScenario> $candidates
     * @param array<string, true> $seen
     * @param array<string, mixed> $record
     * @param array<string, array<string, mixed>> $facts
     * @param array<string, array<string, mixed>> $evidence
     * @param list<string> $prerequisites
     * @param list<string> $steps
     * @param list<string> $limitations
     */
    private function addRecord(array &$candidates, array &$seen, int &$overflow, int &$candidateRecords, array $record, array $facts, array $evidence, string $category, string $title, string $reason, array $prerequisites, array $steps, string $question, array $limitations): void
    {
        $factIds = $this->recordFactIds($record);
        if ($factIds === []) {
            if ($this->hasFactReferenceDeclaration($record)) {
                $this->markInvalidReferenceCandidate($seen, $overflow, $category, $record);
            }
            return;
        }
        $validFacts = [];
        $evidenceRefs = [];
        $invalidReference = false;
        foreach ($factIds as $factId) {
            $fact = $facts[$factId] ?? null;
            $evidenceId = is_array($fact) ? ($fact['evidence_id'] ?? null) : null;
            $item = is_string($evidenceId) ? ($evidence[$evidenceId] ?? null) : null;
            if (!is_array($fact) || !is_array($item) || !is_string($item['path'] ?? null) || !is_int($item['start_line'] ?? null) || !is_int($item['end_line'] ?? null)) {
                $invalidReference = true;
                break;
            }
            $validFacts[] = $factId;
            $evidenceRefs[$evidenceId] = ['evidence_id' => $evidenceId, 'path' => $item['path'], 'start_line' => $item['start_line'], 'end_line' => $item['end_line']];
        }
        if ($invalidReference) {
            $this->markInvalidReferenceCandidate($seen, $overflow, $category, $record);
            return;
        }
        $details = $this->recordSummary($record);
        if ($details !== '') {
            $reason .= ' Statically reported details: ' . $details . '.';
        }
        $this->addCandidate($candidates, $seen, $overflow, $candidateRecords, $this->scenario($category, $title, $reason, $prerequisites, $steps, $question, $limitations, $validFacts, array_values($evidenceRefs)));
    }

    /**
     * @param array<string, mixed> $record
     * @return list<string>
     */
    private function recordFactIds(array $record): array
    {
        $ids = [];
        $seen = [];
        foreach (['fact_id', 'service_tag_fact_id', '_subscriber_fact_id'] as $key) {
            if (is_string($record[$key] ?? null) && $record[$key] !== '') {
                $this->appendFactId($ids, $seen, $record[$key]);
            }
        }
        foreach (['handler_fact_ids'] as $key) {
            foreach (is_array($record[$key] ?? null) ? $record[$key] : [] as $id) {
                if (is_string($id) && $id !== '') {
                    $this->appendFactId($ids, $seen, $id);
                    if (count($ids) > self::MAX_REFERENCES) {
                        return $ids;
                    }
                }
            }
        }
        foreach (['subscriptions', 'fields', 'tags'] as $key) {
            foreach (is_array($record[$key] ?? null) ? $record[$key] : [] as $child) {
                if (is_array($child) && is_string($child['fact_id'] ?? null)) {
                    $this->appendFactId($ids, $seen, $child['fact_id']);
                    if (count($ids) > self::MAX_REFERENCES) {
                        return $ids;
                    }
                }
            }
        }
        return $ids;
    }

    /** @param array<string, mixed> $record */
    private function hasFactReferenceDeclaration(array $record): bool
    {
        foreach (['fact_id', 'service_tag_fact_id', '_subscriber_fact_id'] as $key) {
            if (array_key_exists($key, $record) && $record[$key] !== null) {
                return true;
            }
        }
        if (array_key_exists('handler_fact_ids', $record) && $record['handler_fact_ids'] !== null && $record['handler_fact_ids'] !== []) {
            return true;
        }
        foreach (['subscriptions', 'fields', 'tags'] as $key) {
            foreach ($this->records($record[$key] ?? []) as $child) {
                if (array_key_exists('fact_id', $child) && $child['fact_id'] !== null) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * @param array<string, true> $seen
     * @param array<array-key, mixed> $record
     */
    private function markInvalidReferenceCandidate(array &$seen, int &$overflow, string $category, array $record): void
    {
        $encoded = json_encode([$category, $record], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $id = 'qa-invalid-' . substr(hash('sha256', $encoded), 0, 32);
        if (isset($seen[$id])) {
            return;
        }
        if (count($seen) < self::MAX_DEDUPLICATION_KEYS) {
            $seen[$id] = true;
        }
        ++$overflow;
    }

    /**
     * @param list<string> $ids
     * @param array<string, true> $seen
     */
    private function appendFactId(array &$ids, array &$seen, string $id): void
    {
        if (!isset($seen[$id])) {
            $ids[] = $id;
            $seen[$id] = true;
        }
    }

    /**
     * @param list<QaScenario> $candidates
     * @param array<string, true> $seen
     */
    private function addCandidate(array &$candidates, array &$seen, int &$overflow, int &$candidateRecords, QaScenario $scenario): void
    {
        if (isset($seen[$scenario->id])) {
            return;
        }
        // Even after the global deduplication map is full, avoid adding a duplicate
        // of a currently retained scenario. Older omitted IDs remain outside the
        // supported deduplication boundary and are accounted for conservatively.
        if (count($seen) >= self::MAX_DEDUPLICATION_KEYS) {
            foreach ($candidates as $retained) {
                if ($retained->id === $scenario->id) {
                    return;
                }
            }
        } else {
            $seen[$scenario->id] = true;
        }
        if (count($scenario->factIds) > self::MAX_REFERENCES || count($scenario->evidence) > self::MAX_REFERENCES || count($scenario->unresolvedReferences) > self::MAX_UNRESOLVED_REFERENCES) {
            ++$overflow;
            return;
        }
        foreach ([...$scenario->factIds, ...array_column($scenario->evidence, 'evidence_id'), ...array_column($scenario->evidence, 'path'), ...array_column($scenario->unresolvedReferences, 'locator'), ...array_column($scenario->unresolvedReferences, 'path')] as $value) {
            if (strlen($value) > 1024) {
                ++$overflow;
                return;
            }
        }
        if ($candidateRecords < self::MAX_INTERMEDIATE_SCENARIOS) {
            $candidates[] = $scenario;
            ++$candidateRecords;
            return;
        }

        $counts = [];
        foreach ($candidates as $retained) {
            $counts[$retained->category] = ($counts[$retained->category] ?? 0) + 1;
        }
        $incomingCount = $counts[$scenario->category] ?? 0;
        $largestCategory = null;
        $largestCount = 0;
        foreach ($this->orderedCategories(array_keys($counts)) as $category) {
            if ($counts[$category] > $largestCount) {
                $largestCategory = $category;
                $largestCount = $counts[$category];
            }
        }

        // If a later category is underrepresented, trade one retained item from
        // the largest bucket for this candidate. This keeps intermediate storage
        // at 1000 objects while preventing early generators from starving later
        // categories. Any traded item remains counted as omitted.
        if ($largestCategory !== null && $incomingCount < $largestCount) {
            for ($index = count($candidates) - 1; $index >= 0; --$index) {
                if ($candidates[$index]->category === $largestCategory) {
                    array_splice($candidates, $index, 1);
                    $candidates[] = $scenario;
                    ++$overflow;
                    return;
                }
            }
        }

        ++$overflow;
    }

    /**
     * Select candidates by round-robin over categories, then return them grouped
     * in a stable category/title/ID order. Exhausted categories leave their share
     * available to categories that still have candidates.
     *
     * @param list<QaScenario> $candidates
     * @return list<QaScenario>
     */
    private function selectCandidates(array $candidates, int $maximum): array
    {
        $groups = [];
        foreach ($candidates as $candidate) {
            $groups[$candidate->category][] = $candidate;
        }
        foreach ($groups as &$group) {
            usort($group, static fn (QaScenario $a, QaScenario $b): int => [$a->title, $a->id] <=> [$b->title, $b->id]);
        }
        unset($group);

        $selected = [];
        $categories = $this->orderedCategories(array_keys($groups));
        for ($round = 0; count($selected) < $maximum; ++$round) {
            $added = false;
            foreach ($categories as $category) {
                if (isset($groups[$category][$round])) {
                    $selected[] = $groups[$category][$round];
                    $added = true;
                    if (count($selected) === $maximum) {
                        break;
                    }
                }
            }
            if (!$added) {
                break;
            }
        }

        $categoryOrder = array_flip(self::CATEGORY_ORDER);
        usort($selected, static function (QaScenario $a, QaScenario $b) use ($categoryOrder): int {
            return [($categoryOrder[$a->category] ?? count($categoryOrder)), $a->category, $a->title, $a->id]
                <=> [($categoryOrder[$b->category] ?? count($categoryOrder)), $b->category, $b->title, $b->id];
        });

        return $selected;
    }

    /**
     * Orders known categories by policy and unknown categories lexically afterward.
     *
     * @param list<string> $categories
     * @return list<string>
     */
    private function orderedCategories(array $categories): array
    {
        $order = array_flip(self::CATEGORY_ORDER);
        usort($categories, static fn (string $a, string $b): int => [($order[$a] ?? count($order)), $a] <=> [($order[$b] ?? count($order)), $b]);
        return $categories;
    }

    /**
     * @param list<string> $prerequisites
     * @param list<string> $steps
     * @param list<string> $limitations
     * @param list<string> $factIds
     * @param list<array{evidence_id: string, path: string, start_line: int, end_line: int}> $evidence
     * @param list<array{locator: string, kind: string, path: string, line: int}> $unresolved
     */
    private function scenario(string $category, string $title, string $reason, array $prerequisites, array $steps, string $question, array $limitations, array $factIds = [], array $evidence = [], array $unresolved = []): QaScenario
    {
        $truncated = false;
        $title = $this->bounded($title, 300, $truncated);
        $reason = $this->bounded($reason, 2000, $truncated);
        $question = $this->bounded($question, 1000, $truncated);
        $prerequisites = array_map(fn (string $value): string => $this->bounded($value, 1000, $truncated), array_slice($prerequisites, 0, 20));
        $steps = array_map(fn (string $value): string => $this->bounded($value, 1000, $truncated), array_slice($steps, 0, 20));
        $limitations = array_map(fn (string $value): string => $this->bounded($value, 1000, $truncated), array_slice($limitations, 0, 19));
        if ($truncated) {
            $limitations[] = 'One or more recommendation text fields were safely shortened to fit the report contract.';
        }
        $seed = json_encode([$category, $title, $factIds, $evidence, $unresolved], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return new QaScenario('qa-' . substr(hash('sha256', $seed), 0, 32), $category, $title, $reason, $prerequisites, $steps, $question, array_values(array_unique($limitations)), array_values(array_unique($factIds)), $evidence, $unresolved);
    }

    private function bounded(string $value, int $maximum, bool &$truncated): string
    {
        if (preg_match('//u', $value) !== 1) {
            $truncated = true;
            return '[invalid UTF-8 omitted]';
        }
        if (preg_match('/\A.{0,' . $maximum . '}\z/us', $value) === 1) {
            return $value;
        }
        $truncated = true;
        preg_match('/\A.{0,' . ($maximum - 1) . '}/us', $value, $matches);
        return ($matches[0] ?? '') . '…';
    }

    /**
     * @param array<string, mixed> $route
     * @param array<string, array<string, mixed>> $facts
     * @param array<string, array<string, mixed>> $evidence
     */
    private function isClassRouteDefaults(array $route, array $facts, array $evidence): bool
    {
        if (($route['method'] ?? null) !== null || !is_string($route['fact_id'] ?? null)) {
            return false;
        }
        $fact = $facts[$route['fact_id']] ?? null;
        $item = is_array($fact) ? ($evidence[$fact['evidence_id'] ?? ''] ?? null) : null;
        $detailsValue = $fact['details'] ?? null;
        $details = is_array($detailsValue) ? $detailsValue : (is_object($detailsValue) ? get_object_vars($detailsValue) : []);
        return is_array($item)
            && str_ends_with(strtolower((string) ($item['path'] ?? '')), '.php')
            && array_key_exists('method', $details)
            && $details['method'] === null
            && is_string($details['controller'] ?? null);
    }

    /**
     * @param array<string, mixed> $record
     * @param array<string, array<string, mixed>> $facts
     * @param array<string, array<string, mixed>> $evidence
     */
    private function recordSourceHasExtension(array $record, array $facts, array $evidence, string $extension): bool
    {
        foreach ($this->recordFactIds($record) as $factId) {
            $fact = $facts[$factId] ?? null;
            $item = is_array($fact) ? ($evidence[$fact['evidence_id'] ?? ''] ?? null) : null;
            if (is_array($item) && str_ends_with(strtolower((string) ($item['path'] ?? '')), '.' . $extension)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param mixed $records
     * @return array<string, array<string, mixed>>
     */
    private function index(mixed $records): array
    {
        $result = [];
        foreach ($this->records($records) as $record) {
            if (is_string($record['id'] ?? null)) {
                $result[$record['id']] = $record;
            }
        }
        return $result;
    }

    /**
     * @param array<string, mixed> $record
     * @param list<string> $keys
     */
    private function firstString(array $record, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (is_string($record[$key] ?? null) && $record[$key] !== '') {
                $truncated = false;
                return $this->bounded($record[$key], 512, $truncated);
            }
        }
        return null;
    }

    /** @param array<string, mixed> $record */
    private function recordSummary(array $record): string
    {
        $parts = [];
        foreach (['path', 'name', 'methods', 'scope', 'event', 'handler', 'technical_name', 'default_interval_seconds', 'key', 'method', 'creation_timestamp', 'operation_categories', 'entity_name', 'kind', 'storage_name', 'property_name', 'decorates', 'alias_target', 'source_format'] as $key) {
            $value = $record[$key] ?? null;
            if (is_string($value) && $value !== '') {
                $truncated = false;
                $parts[] = $key . '=' . $this->bounded($value, 128, $truncated);
            } elseif (is_int($value)) {
                $parts[] = $key . '=' . $value;
            } elseif (is_array($value) && $value !== [] && count($value) <= 8 && array_is_list($value)) {
                $strings = array_map(static function (string $item): string {
                    if (preg_match('//u', $item) !== 1) {
                        return '[invalid UTF-8 omitted]';
                    }
                    if (preg_match('/\A.{0,128}\z/us', $item) === 1) {
                        return $item;
                    }
                    preg_match('/\A.{0,127}/us', $item, $matches);
                    return ($matches[0] ?? '') . '…';
                }, array_values(array_filter($value, 'is_string')));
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
        return implode('; ', array_slice(array_unique($parts), 0, 12));
    }

    /** @param array<string, mixed> $record */
    private function dalSummary(array $record): string
    {
        $parts = [];
        foreach (['declaring_class', 'declaring_method', 'operation', 'entity_name', 'class', 'related_definition_class'] as $key) {
            if (is_string($record[$key] ?? null) && $record[$key] !== '') {
                $parts[] = $key . '=' . $record[$key];
            }
        }
        foreach ($this->records($record['fields'] ?? []) as $field) {
            $fieldParts = [];
            foreach (['storage_name', 'property_name', 'type', 'field_type'] as $key) {
                if (is_string($field[$key] ?? null) && $field[$key] !== '') {
                    $fieldParts[] = $key . '=' . $field[$key];
                }
            }
            if ($fieldParts !== []) {
                $parts[] = 'field(' . implode(', ', $fieldParts) . ')';
            }
        }
        return implode('; ', $parts);
    }

    /**
     * Finds handler methods only when the task declaration and handler record explicitly agree.
     *
     * @param array<string, mixed> $task
     * @param mixed $handlerRecords
     * @return list<string>
     */
    private function scheduledHandlerDetails(array $task, mixed $handlerRecords): array
    {
        $taskClass = $this->firstString($task, ['task_class', 'class']);
        $declaredClasses = is_array($task['handler_classes'] ?? null)
            ? array_values(array_filter($task['handler_classes'], 'is_string'))
            : [];
        if ($taskClass === null || $declaredClasses === []) {
            return [];
        }
        $details = [];
        foreach ($this->records($handlerRecords) as $handler) {
            $handlerClass = $this->firstString($handler, ['handler_class', 'class']);
            if (($handler['task_class'] ?? null) !== $taskClass || $handlerClass === null || !in_array($handlerClass, $declaredClasses, true)) {
                continue;
            }
            $method = $this->firstString($handler, ['method']);
            $details[$handlerClass . ($method === null ? '::[method unresolved]' : '::' . $method . '()')] = true;
        }
        $result = array_keys($details);
        sort($result);
        return $result;
    }

    /** @param array<string, mixed> $record */
    private function serviceSummary(array $record): string
    {
        $parts = [];
        foreach (['id', 'class', 'alias_target', 'decorates', 'source_format', 'decoration_priority'] as $key) {
            if (is_string($record[$key] ?? null) || is_int($record[$key] ?? null)) {
                $parts[] = $key . '=' . $record[$key];
            }
        }
        return implode('; ', $parts);
    }

    /** @param array<string, mixed> $report */
    private function platformInputCount(array $report): int
    {
        $count = 0;
        foreach (['routes', 'route_imports', 'subscribers', 'commands', 'scheduled_tasks', 'scheduled_task_handlers', 'configuration', 'system_config_accesses', 'migrations', 'dal', 'lifecycle', 'services'] as $key) {
            $count += count($this->records($report[$key] ?? []));
        }
        return $count;
    }

    /** @param array<string, mixed> $record */
    private function unresolvedLocator(int|string $position, array $record): string
    {
        $encoded = json_encode([$position, $record], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return 'unresolved-' . substr(hash('sha256', $encoded), 0, 24);
    }
}
