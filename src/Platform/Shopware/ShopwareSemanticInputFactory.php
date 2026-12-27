<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Semantic\SemanticInput;
use LogicException;

/** Maps Shopware's validated platform records to platform-neutral semantic inputs. */
final readonly class ShopwareSemanticInputFactory
{
    public function create(SourceAnalysisResult $source, PlatformAnalysisResult $platform, string $upstreamReportStatus): SemanticInput
    {
        if (!in_array($upstreamReportStatus, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)) {
            throw new \InvalidArgumentException('Semantic input requires a valid upstream report status.');
        }
        if ($upstreamReportStatus === 'NOT_ANALYZED' || $platform->selection->value === 'none'
            || ($platform->selection->value === 'auto' && $platform->detection['status'] === 'ABSENT')) {
            return new SemanticInput('NOT_ANALYZED', [], [], ['No selected, analyzed platform declarations are available.'], false, []);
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
                $class = (string) ($subscriber['class'] ?? '');
                $method = is_string($handler) && $handler !== '' ? $class . '::' . $handler : null;
                $description = is_string($event) && $event !== '' ? 'Declares event ' . $event : 'Declares a subscription with an unresolved event identifier';
                if ($method !== null) {
                    $description .= ' handled by ' . $method . '.';
                } else {
                    $description .= '.';
                }
                $limitations = [];
                if (!is_string($event) || $event === '') {
                    $limitations[] = 'The event identifier is unresolved.';
                }
                if ($method === null) {
                    $limitations[] = 'The handler method is unresolved.';
                }
                $addCapability('EVENT_DRIVEN_INTEGRATION', $class . ':' . (string) $event . ':' . (string) $handler, 'Event-driven integration', $description, $ids, array_filter([$class, $method]), $limitations);
                if (is_string($handler) && $handler !== '' && is_string($event) && $event !== '') {
                    $addRelationship('SUBSCRIBER_HANDLER', $class, $method ?? '', 'Declares event ' . $event . ' on this handler method.', $ids);
                }
            }
        }
        foreach ($platform->routes as $route) {
            $component = (string) ($route['controller'] ?? '');
            $method = $route['method'] ?? null;
            $routeName = is_string($route['name'] ?? null) && $route['name'] !== '' ? $route['name'] : (is_string($route['path'] ?? null) && $route['path'] !== '' ? $route['path'] : null);
            if ($component === '' || !is_string($method) || $method === '' || $routeName === null) {
                continue;
            }
            $methodId = $component . '::' . $method;
            $ids = [$route['fact_id'] ?? ''];
            $details = [];
            if (is_string($route['name'] ?? null) && $route['name'] !== '') {
                $details[] = 'name ' . $route['name'];
            }
            if (is_string($route['path'] ?? null) && $route['path'] !== '') {
                $details[] = 'path ' . $route['path'];
            }
            $httpMethods = array_values(array_filter($route['methods'] ?? [], 'is_string'));
            $description = 'Route on ' . $methodId . ' declares ' . implode(' and ', $details);
            if ($httpMethods !== []) {
                $description .= ' with HTTP methods ' . implode(', ', $httpMethods);
            }
            $description .= '.';
            $limitations = [];
            if (!is_string($route['path'] ?? null) || $route['path'] === '') {
                $limitations[] = 'A literal route path is not available.';
            }
            if ($httpMethods === []) {
                $limitations[] = 'HTTP methods are not explicitly declared.';
            }
            $addCapability('HTTP_ENTRY_POINT', $methodId . ':' . $routeName, 'HTTP entry point', $description, $ids, [$methodId, $routeName], $limitations);
            $addRelationship('CONTROLLER_ROUTE', $methodId, $routeName, 'Controller method declares this route.', $ids);
        }
        foreach ($platform->commands as $command) {
            $class = (string) ($command['class'] ?? '');
            $name = is_string($command['name'] ?? null) ? $command['name'] : '';
            $handler = is_string($command['handler'] ?? null) && $command['handler'] !== '' ? $class . '::' . $command['handler'] : null;
            $ids = [$command['fact_id'] ?? '', $command['service_tag_fact_id'] ?? ''];
            $description = $name !== '' ? 'Declares CLI command ' . $name . ' on ' . $class : 'Declares a CLI command class with no statically established command name: ' . $class;
            if ($handler !== null) {
                $description .= '; declared execution method ' . $handler;
            }
            if (is_string($command['description'] ?? null) && $command['description'] !== '') {
                $description .= '; description: ' . $command['description'];
            }
            $description .= '.';
            $limitations = [];
            if ($name === '') {
                $limitations[] = 'A literal command name is not available.';
            }
            if ($handler === null) {
                $limitations[] = 'A supported command execution method was not established.';
            }
            $addCapability('CLI_COMMAND', $class . ':' . $name, 'CLI command', $description, $ids, array_filter([$class, $handler]), $limitations);
            if ($class !== '' && $handler !== null && $name !== '') {
                $addRelationship('COMMAND_METHOD', $class, $handler, 'Command ' . $name . ' declares this execution method.', $ids);
            }
        }
        foreach ($platform->scheduledTasks as $task) {
            $class = (string) ($task['task_class'] ?? '');
            $name = (string) ($task['technical_name'] ?? '');
            $ids = [$task['fact_id'] ?? '', ...($task['handler_fact_ids'] ?? [])];
            $interval = $task['default_interval_seconds'] ?? null;
            $description = $name !== '' ? 'Declares scheduled task ' . $name : 'Declares scheduled task class ' . $class . ' with no literal technical name';
            if (is_int($interval)) {
                $description .= '; default interval ' . $interval . ' seconds';
            }
            $description .= '.';
            $limitations = ['A declaration does not establish that the task is scheduled or dispatched at runtime.'];
            if (!is_int($interval)) {
                $limitations[] = 'A literal default interval is not available.';
            }
            $addCapability('SCHEDULED_PROCESSING', $class . ':' . $name, 'Scheduled processing', $description, $ids, array_filter([$class, ...($task['handler_classes'] ?? [])]), $limitations);
        }
        foreach ($platform->scheduledTaskHandlers as $handler) {
            $ids = [$handler['fact_id'] ?? '', $handler['service_tag_fact_id'] ?? ''];
            if (is_string($handler['method'] ?? null) && $handler['method'] !== '') {
                $addRelationship('SCHEDULED_TASK_HANDLER', (string) ($handler['task_class'] ?? ''), (string) ($handler['handler_class'] ?? '') . '::' . $handler['method'], 'A static task-to-handler declaration identifies this handler method.', $ids);
            }
        }
        foreach ($platform->systemConfigAccesses as $access) {
            $addCapability('CONFIGURATION_ACCESS', $access['key'], 'Configuration access', 'SystemConfigService::' . $access['method'] . '() accesses the literal key ' . $access['key'] . '.', [$access['fact_id']]);
        }
        foreach ($platform->migrations as $migration) {
            $class = (string) ($migration['class'] ?? '');
            $operations = array_values(array_filter($migration['operation_categories'] ?? [], 'is_string'));
            $details = [];
            if ($migration['has_update'] ?? false) {
                $details[] = 'update()';
            }
            if ($migration['has_update_destructive'] ?? false) {
                $details[] = 'updateDestructive()';
            }
            $description = 'Migration ' . $class . ' declares ' . ($details !== [] ? implode(' and ', $details) : 'no supported update method');
            if ($operations !== []) {
                $description .= '; statically observed operation categories: ' . implode(', ', $operations);
            }
            $description .= '.';
            $addCapability('DATABASE_MIGRATION', $class, 'Database migration', $description, [$migration['fact_id'] ?? ''], [$class]);
        }
        foreach ($platform->dal as $dal) {
            $class = (string) ($dal['class'] ?? '');
            $ids = [$dal['fact_id'] ?? '', ...array_map(static fn (array $field): string => (string) ($field['fact_id'] ?? ''), $dal['fields'] ?? [])];
            if (($dal['kind'] ?? '') === 'REPOSITORY_OPERATION') {
                $description = 'EntityRepository operation ' . (string) ($dal['operation'] ?? '(unresolved)') . ' is statically declared in ' . $class . '::' . (string) ($dal['method'] ?? '(unknown method)') . '().';
            } elseif (($dal['kind'] ?? '') === 'ENTITY_EXTENSION') {
                $description = 'Entity extension ' . $class . ' declares a relationship to definition ' . (string) ($dal['related_definition_class'] ?? '(unresolved)') . '.';
            } else {
                $description = 'Entity definition ' . $class . ' declares entity ' . (string) ($dal['entity_name'] ?? '(unresolved)') . '.';
            }
            $addCapability('DAL_INTEGRATION', $class . ':' . (string) ($dal['operation'] ?? $dal['entity_name'] ?? $dal['related_definition_class'] ?? ''), 'Data abstraction layer integration', $description, $ids, array_filter([$class, $dal['entity_name'] ?? null, $dal['related_definition_class'] ?? null]));
            if (($dal['kind'] ?? '') === 'ENTITY_EXTENSION' && is_string($dal['related_definition_class'] ?? null) && $dal['related_definition_class'] !== '') {
                $addRelationship('DAL_EXTENSION_DEFINITION', $class, $dal['related_definition_class'], 'Entity extension declares its related definition.', [$dal['fact_id'] ?? '']);
            }
        }
        foreach ($platform->lifecycle as $lifecycle) {
            $class = (string) ($lifecycle['class'] ?? '');
            $method = (string) ($lifecycle['method'] ?? '');
            $calls = array_values(array_filter($lifecycle['visible_calls'] ?? [], 'is_string'));
            $description = 'Shopware plugin class ' . $class . ' declares lifecycle method ' . $method . '().';
            if ($calls !== []) {
                $description .= ' Directly visible calls: ' . implode(', ', $calls) . '.';
            }
            $addCapability('PLUGIN_LIFECYCLE', $class . '::' . $method, 'Plugin lifecycle hook', $description, [$lifecycle['fact_id'] ?? ''], array_filter([$class, $method]));
        }
        foreach ($platform->services as $service) {
            if (is_string($service['decorates'] ?? null) && $service['decorates'] !== '') {
                $class = (string) ($service['class'] ?? $service['id'] ?? 'service');
                $id = (string) ($service['id'] ?? $class);
                $addCapability('SERVICE_DECORATION', $id . ':' . $service['decorates'], 'Service decoration', 'Service ' . $id . ' decorates service ' . $service['decorates'] . '.', [$service['fact_id'] ?? ''], array_filter([$id, $class, $service['decorates']]));
                $addRelationship('SERVICE_DECORATION', $id, $service['decorates'], 'Service declaration names the decorated service.', [$service['fact_id'] ?? '']);
            }
        }

        ksort($capabilities);
        ksort($relationships);
        $partial = $upstreamReportStatus === 'PARTIAL';
        $limitations = [];
        if ($partial) {
            $limitations[] = 'The v4 source or platform report is PARTIAL because of incomplete or unsupported analysis input.';
        }
        if ($platform->limitExceeded) {
            $limitations[] = 'A source or platform output limit was reached; the result is bounded and partial.';
        }
        if ($capabilities === [] && $relationships === []) {
            $limitations[] = 'No supported evidence-backed capability declarations were found.';
        }

        return new SemanticInput($partial ? 'PARTIAL' : 'COMPLETE', array_values($capabilities), array_values($relationships), $limitations, $platform->limitExceeded, array_keys($knownFacts));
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

}
