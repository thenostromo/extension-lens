<?php

declare(strict_types=1);

namespace ExtensionLens\Semantic;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Platform\Shopware\PlatformAnalysisResult;
use ExtensionLens\Report\AnalysisStatus;
use LogicException;

/** Groups validated static records into cautious, evidence-linked capability descriptions. */
final readonly class SemanticAnalyzer
{
    public function __construct(private int $maxCapabilities = 500, private int $maxRelationships = 1000)
    {
        if ($maxCapabilities < 1 || $maxRelationships < 1) {
            throw new \InvalidArgumentException('Semantic result limits must be positive.');
        }
    }

    public function analyze(SourceAnalysisResult $source, PlatformAnalysisResult $platform): SemanticAnalysisResult
    {
        if ($source->status === AnalysisStatus::NotAnalyzed || $platform->selection->value === 'none'
            || ($platform->selection->value === 'auto' && $platform->detection['status'] === 'ABSENT')) {
            return new SemanticAnalysisResult('NOT_ANALYZED', [], [], ['No selected, analyzed platform declarations are available.'], false);
        }

        $knownFacts = [];
        foreach ([...$source->ast->facts, ...$platform->facts] as $fact) {
            $knownFacts[$fact->id] = true;
        }
        $capabilities = [];
        $relationships = [];
        $addCapability = function (string $category, string $subject, string $title, string $description, array $factIds, array $related = [], array $limitations = []) use (&$capabilities, $knownFacts): void {
            $factIds = $this->validatedFactIds($factIds, $knownFacts);
            if ($factIds === []) {
                return;
            }
            $related = array_values(array_unique(array_filter($related, 'is_string')));
            sort($factIds);
            sort($related);
            $id = 'cap-' . substr(hash('sha256', $category . "\0" . $subject . "\0" . implode("\0", $factIds)), 0, 40);
            $capabilities[$id] = ['id' => $id, 'category' => $category, 'title' => $title, 'description' => $description, 'related_components' => $related, 'supporting_fact_ids' => $factIds, 'limitations' => array_values(array_unique($limitations))];
        };
        $addRelationship = function (string $kind, string $from, string $to, string $description, array $factIds) use (&$relationships, $knownFacts): void {
            $factIds = $this->validatedFactIds($factIds, $knownFacts);
            if ($factIds === [] || $from === '' || $to === '') {
                return;
            }
            sort($factIds);
            $id = 'rel-' . substr(hash('sha256', $kind . "\0" . $from . "\0" . $to . "\0" . implode("\0", $factIds)), 0, 40);
            $relationships[$id] = ['id' => $id, 'kind' => $kind, 'from' => $from, 'to' => $to, 'description' => $description, 'supporting_fact_ids' => $factIds, 'limitations' => ['This records a static declaration and does not establish runtime execution.']];
        };

        foreach ($platform->subscribers as $subscriber) {
            foreach ($subscriber['subscriptions'] as $subscription) {
                $handler = $subscription['handler'] ?? null;
                $event = $subscription['event'] ?? null;
                $ids = [$subscriber['fact_id'] ?? '', $subscription['fact_id'] ?? ''];
                $addCapability('EVENT_DRIVEN_INTEGRATION', (string) ($subscriber['class'] ?? '') . ':' . (string) $event . ':' . (string) $handler, 'Event-driven integration', 'A subscriber declares a handler for event ' . (is_string($event) ? $event : '(unresolved)') . '.', $ids, array_filter([$subscriber['class'] ?? null, $handler]));
                if (is_string($handler) && $handler !== '' && is_string($event) && $event !== '') {
                    $addRelationship('SUBSCRIBER_HANDLER', (string) $subscriber['class'], (string) $handler, 'Subscriber declares this method for event ' . $event . '.', $ids);
                }
            }
        }
        foreach ($platform->routes as $route) {
            $component = (string) ($route['controller'] ?? '');
            $routeName = (string) ($route['name'] ?? $route['path'] ?? 'route');
            $ids = [$route['fact_id'] ?? ''];
            $addCapability('HTTP_ENTRY_POINT', $component . ':' . $routeName, 'HTTP entry point', 'A route declaration exposes the statically declared path ' . (string) ($route['path'] ?? '(unspecified)') . '.', $ids, array_filter([$component, $route['method'] ?? null]));
            if ($component !== '' && $routeName !== '') {
                $addRelationship('CONTROLLER_ROUTE', $component, $routeName, 'Controller route declaration.', $ids);
            }
        }
        foreach ($platform->commands as $command) {
            $class = (string) ($command['class'] ?? '');
            $name = (string) ($command['name'] ?? '');
            $ids = [$command['fact_id'] ?? '', $command['service_tag_fact_id'] ?? ''];
            $addCapability('CLI_COMMAND', $class . ':' . $name, 'CLI command', 'A command declaration names ' . ($name !== '' ? $name : '(dynamic or absent command)') . '.', $ids, array_filter([$class, $command['handler'] ?? null]));
            if ($class !== '' && is_string($command['handler'] ?? null) && $command['handler'] !== '') {
                $addRelationship('COMMAND_METHOD', $class, $command['handler'], 'Command declaration identifies this method.', $ids);
            }
        }
        foreach ($platform->scheduledTasks as $task) {
            $class = (string) ($task['task_class'] ?? '');
            $name = (string) ($task['technical_name'] ?? '');
            $ids = [$task['fact_id'] ?? '', ...($task['handler_fact_ids'] ?? [])];
            $addCapability('SCHEDULED_PROCESSING', $class . ':' . $name, 'Scheduled processing', 'A scheduled task declaration defines the technical name ' . ($name !== '' ? $name : '(unresolved)') . '.', $ids, array_filter([$class, ...($task['handler_classes'] ?? [])]), ['A declaration does not establish that the task is scheduled or dispatched at runtime.']);
        }
        foreach ($platform->scheduledTaskHandlers as $handler) {
            $ids = [$handler['fact_id'] ?? '', $handler['service_tag_fact_id'] ?? ''];
            if (is_string($handler['method'] ?? null) && $handler['method'] !== '') {
                $addRelationship('SCHEDULED_TASK_HANDLER', (string) ($handler['task_class'] ?? ''), (string) ($handler['handler_class'] ?? '') . '::' . $handler['method'], 'A static task-to-handler declaration identifies this handler method.', $ids);
            }
        }
        foreach ($platform->systemConfigAccesses as $access) {
            $addCapability('CONFIGURATION_ACCESS', $access['key'], 'Configuration access', 'A supported SystemConfigService call references a literal configuration key.', [$access['fact_id']]);
        }
        foreach ($platform->migrations as $migration) {
            $class = (string) ($migration['class'] ?? '');
            $addCapability('DATABASE_MIGRATION', $class, 'Database migration', 'A migration class declares update methods and any statically classified database operation categories.', [$migration['fact_id'] ?? ''], [$class]);
        }
        foreach ($platform->dal as $dal) {
            $class = (string) ($dal['class'] ?? '');
            $ids = [$dal['fact_id'] ?? '', ...array_map(static fn (array $field): string => (string) ($field['fact_id'] ?? ''), $dal['fields'] ?? [])];
            $addCapability('DAL_INTEGRATION', $class, 'Data abstraction layer integration', 'A Shopware data abstraction layer declaration contains statically supported entity or extension details.', $ids, array_filter([$class, $dal['entity_name'] ?? null, $dal['related_definition_class'] ?? null]));
            if (($dal['kind'] ?? '') === 'ENTITY_EXTENSION' && is_string($dal['related_definition_class'] ?? null) && $dal['related_definition_class'] !== '') {
                $addRelationship('DAL_EXTENSION_DEFINITION', $class, $dal['related_definition_class'], 'Entity extension declares its related definition.', [$dal['fact_id'] ?? '']);
            }
        }
        foreach ($platform->lifecycle as $lifecycle) {
            $addCapability('PLUGIN_LIFECYCLE', (string) ($lifecycle['class'] ?? '') . '::' . (string) ($lifecycle['method'] ?? ''), 'Plugin lifecycle hook', 'A Shopware plugin class declares a lifecycle method override.', [$lifecycle['fact_id'] ?? ''], array_filter([$lifecycle['class'] ?? null, $lifecycle['method'] ?? null]));
        }
        foreach ($platform->services as $service) {
            if (is_string($service['decorates'] ?? null) && $service['decorates'] !== '') {
                $class = (string) ($service['class'] ?? $service['id'] ?? 'service');
                $id = (string) ($service['id'] ?? $class);
                $addCapability('SERVICE_DECORATION', $id . ':' . $service['decorates'], 'Service decoration', 'A service declaration decorates the explicitly named service.', [$service['fact_id'] ?? ''], array_filter([$id, $class, $service['decorates']]));
                $addRelationship('SERVICE_DECORATION', $id, $service['decorates'], 'Service declaration names the decorated service.', [$service['fact_id'] ?? '']);
            }
        }

        ksort($capabilities);
        ksort($relationships);
        $limitReached = count($capabilities) > $this->maxCapabilities || count($relationships) > $this->maxRelationships;
        $capabilities = array_slice(array_values($capabilities), 0, $this->maxCapabilities);
        $relationships = array_slice(array_values($relationships), 0, $this->maxRelationships);
        $partial = $source->status === AnalysisStatus::Partial || $platform->unresolved !== [] || $platform->limitExceeded || $limitReached;
        $limitations = [];
        if ($source->status === AnalysisStatus::Partial || $platform->unresolved !== []) {
            $limitations[] = 'Upstream source or platform analysis contains unresolved or incomplete declarations.';
        }
        if ($platform->limitExceeded || $limitReached) {
            $limitations[] = 'A source or semantic output limit was reached; the result is bounded and partial.';
        }
        if ($capabilities === [] && $relationships === []) {
            $limitations[] = 'No supported evidence-backed capability declarations were found.';
        }

        $result = new SemanticAnalysisResult($partial ? 'PARTIAL' : 'COMPLETE', $capabilities, $relationships, $limitations, $limitReached);
        $this->validate($result, $knownFacts);
        return $result;
    }

    /**
     * @param array<int|string, mixed> $factIds
     * @param array<string, bool> $knownFacts
     * @return list<string>
     */
    private function validatedFactIds(array $factIds, array $knownFacts): array
    {
        $factIds = array_values(array_unique(array_filter($factIds, static fn (mixed $id): bool => is_string($id) && $id !== '')));
        foreach ($factIds as $id) {
            if (!isset($knownFacts[$id])) {
                throw new LogicException('Semantic observation references a missing direct fact.');
            }
        }
        return $factIds;
    }

    /** @param array<string, true> $knownFacts */
    private function validate(SemanticAnalysisResult $result, array $knownFacts): void
    {
        foreach ([...$result->capabilities, ...$result->relationships] as $record) {
            if ($record['supporting_fact_ids'] === []) {
                throw new LogicException('Semantic observations require supporting direct facts.');
            }
            foreach ($record['supporting_fact_ids'] as $id) {
                if (!isset($knownFacts[$id])) {
                    throw new LogicException('Semantic observation references a missing direct fact.');
                }
            }
        }
    }
}
