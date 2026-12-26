<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

/** Extracts bounded, direct PHP integration declarations without invoking extension code. */
final class IntegrationPointAnalyzer
{
    /** @param list<IndexedFile> $files
     *  @param list<array<string, mixed>> $services
     *  @return array{routes: list<array<string, mixed>>, route_imports: list<array<string, mixed>>, scheduled_task_handlers: list<array<string, mixed>>, commands: list<array<string, mixed>>, scheduled_tasks: list<array<string, mixed>>, migrations: list<array<string, mixed>>, dal: list<array<string, mixed>>, lifecycle: list<array<string, mixed>>}
     */
    public function analyze(array $files, array $services, ShopwarePhpParser $parser, PlatformAnalysisContext $context): array
    {
        $result = ['routes' => [], 'route_imports' => [], 'scheduled_task_handlers' => [], 'commands' => [], 'scheduled_tasks' => [], 'migrations' => [], 'dal' => [], 'lifecycle' => []];
        $serviceTags = [];
        $taskHandlers = [];
        foreach ($services as $service) {
            foreach ($service['tags'] as $tag) {
                $serviceTags[$service['class'] ?? $service['id']][$tag['name']] = $tag;
            }
        }

        foreach ($files as $file) {
            if ($file->type === SourceFileType::Xml && preg_match('~(^|/)routes?\.xml$~i', $file->path) === 1) {
                $this->xmlRoutes($file, $context, $result);
                continue;
            }
            if ($file->type !== SourceFileType::Php) {
                continue;
            }
            $statements = $parser->parse($file);
            if ($statements === null) {
                continue;
            }
            $classNamespaces = [];
            foreach ($statements as $topLevel) {
                $namespace = $topLevel instanceof Stmt\Namespace_ ? $topLevel->name?->toString() : '';
                $scope = $topLevel instanceof Stmt\Namespace_ ? $topLevel->stmts : [$topLevel];
                foreach ($parser->descendants(array_values($scope)) as $candidate) {
                    if ($candidate instanceof Stmt\ClassLike && $candidate->name !== null) {
                        $classNamespaces[spl_object_id($candidate)] = $namespace;
                    }
                }
            }
            foreach ($parser->descendants($statements) as $node) {
                if (!$node instanceof Stmt\ClassLike || $node->name === null) {
                    continue;
                }
                $namespace = $classNamespaces[spl_object_id($node)] ?? '';
                $class = $namespace === '' ? $this->resolved($node->name) : $namespace . '\\' . $node->name->toString();
                $parents = [];
                if ($node instanceof Stmt\Class_ && $node->extends !== null) {
                    $parents[] = $this->resolved($node->extends);
                }
                if ($node instanceof Stmt\Class_ || $node instanceof Stmt\Enum_) {
                    foreach ($node->implements as $implemented) {
                        $parents[] = $this->resolved($implemented);
                    }
                }
                $parents = array_values(array_filter($parents));
                $methods = [];
                foreach ($node->attrGroups as $group) {
                    foreach ($group->attrs as $attribute) {
                        if ($this->resolved($attribute->name) === 'Symfony\\Component\\Routing\\Attribute\\Route') {
                            $route = $this->route($attribute, $class, '', $file, $context);
                            if ($route !== null) {
                                $result['routes'][] = $route;
                            }
                        }
                    }
                }
                foreach ($node->getMethods() as $method) {
                    $methods[strtolower($method->name->toString())] = $method;
                    foreach ($method->attrGroups as $group) {
                        foreach ($group->attrs as $attribute) {
                            if ($this->resolved($attribute->name) === 'Symfony\\Component\\Routing\\Attribute\\Route') {
                                $route = $this->route($attribute, $class, $method->name->toString(), $file, $context);
                                if ($route !== null) {
                                    $result['routes'][] = $route;
                                }
                            }
                            if ($this->resolved($attribute->name) === 'Symfony\\Component\\Console\\Attribute\\AsCommand') {
                                $name = $this->namedOrPositional($attribute->args, 'name', 0);
                                $description = $this->namedOrPositional($attribute->args, 'description', 1);
                                if (is_string($name)) {
                                    $record = $this->factRecord('COMMAND_DECLARATION', $name, $file, $attribute, ['class' => $class, 'description' => $description], $context);
                                    if ($record !== null) {
                                        $result['commands'][] = ['class' => $class, 'name' => $name, 'description' => $description, 'handler' => '__invoke', 'fact_id' => $record];
                                    }
                                } else {
                                    $context->addUnresolved('DYNAMIC_COMMAND_NAME', $file, max(1, $attribute->getStartLine()), 'AsCommand name is not a literal string.');
                                }
                            }
                        }
                    }
                }
                if ($this->hasParent($parents, 'Symfony\\Component\\Console\\Command\\Command')) {
                    $name = null;
                    $description = null;
                    foreach ($node->attrGroups as $group) {
                        foreach ($group->attrs as $attribute) {
                            if ($this->resolved($attribute->name) === 'Symfony\\Component\\Console\\Attribute\\AsCommand') {
                                $name = $this->namedOrPositional($attribute->args, 'name', 0);
                                $description = $this->namedOrPositional($attribute->args, 'description', 1);
                            }
                        }
                    }
                    $configure = $methods['configure'] ?? null;
                    foreach ($parser->descendants($configure === null ? [] : array_values($configure->stmts ?? [])) as $call) {
                        if (!$call instanceof Expr\MethodCall || !$call->name instanceof Node\Identifier || !$call->var instanceof Expr\Variable || $call->var->name !== 'this') {
                            continue;
                        }
                        $value = $call->args[0] ?? null;
                        if (!$value instanceof Node\Arg || !$value->value instanceof Scalar\String_) {
                            continue;
                        }
                        if (strtolower($call->name->toString()) === 'setname') {
                            $name ??= $value->value->value;
                        }
                        if (strtolower($call->name->toString()) === 'setdescription') {
                            $description ??= $value->value->value;
                        }
                    }
                    $commandTag = $serviceTags[$class]['console.command'] ?? null;
                    if ($commandTag !== null) {
                        $name ??= is_string($commandTag['attributes']['command'] ?? null) ? $commandTag['attributes']['command'] : null;
                        $description ??= is_string($commandTag['attributes']['description'] ?? null) ? $commandTag['attributes']['description'] : null;
                    }
                    if (is_string($name) && !$this->containsRecord($result['commands'], $class, $name)) {
                        $id = $this->factRecord('COMMAND_DECLARATION', $name, $file, $node, ['class' => $class, 'description' => $description], $context);
                        if ($id !== null) {
                            $result['commands'][] = ['class' => $class, 'name' => $name, 'description' => $description, 'handler' => isset($methods['execute']) ? 'execute' : (isset($methods['__invoke']) ? '__invoke' : null), 'fact_id' => $id, 'service_tag_fact_id' => $commandTag['fact_id'] ?? $this->autoconfigurationFactId($services, $class)];
                        }
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\MessageQueue\\ScheduledTask\\ScheduledTask')) {
                    $name = $this->literalReturn($methods['gettaskname'] ?? null);
                    $interval = $this->literalReturn($methods['getdefaultinterval'] ?? null);
                    $id = $this->factRecord('SCHEDULED_TASK_DECLARATION', $name ?? $class, $file, $node, ['class' => $class, 'interval' => $interval], $context);
                    if ($id !== null) {
                        $result['scheduled_tasks'][] = ['task_class' => $class, 'technical_name' => $name, 'default_interval_seconds' => $interval, 'handler_classes' => [], 'service_tag_fact_id' => $serviceTags[$class]['shopware.scheduled.task']['fact_id'] ?? null, 'fact_id' => $id];
                    }
                    if ($name === null || $interval === null) {
                        $context->addUnresolved('DYNAMIC_SCHEDULED_TASK_METADATA', $file, max(1, $node->getStartLine()), 'Scheduled task name or interval is not a supported literal return.');
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\MessageQueue\\ScheduledTask\\ScheduledTaskHandler')) {
                    $taskClass = null;
                    foreach ($node->attrGroups as $group) {
                        foreach ($group->attrs as $attribute) {
                            if ($this->resolved($attribute->name) !== 'Symfony\\Component\\Messenger\\Attribute\\AsMessageHandler') {
                                continue;
                            }
                            foreach ($attribute->args as $position => $argument) {
                                if (($argument->name?->toString() === 'handles' || ($argument->name === null && $position === 0)) && $argument->value instanceof Expr\ClassConstFetch && $argument->value->name instanceof Node\Identifier && strtolower($argument->value->name->toString()) === 'class' && $argument->value->class instanceof Node\Name) {
                                    $taskClass = $this->resolved($argument->value->class);
                                }
                            }
                        }
                    }
                    $handlerTag = $serviceTags[$class]['messenger.message_handler'] ?? null;
                    if ($taskClass === null && is_string($handlerTag['attributes']['handles'] ?? null)) {
                        $taskClass = ltrim($handlerTag['attributes']['handles'], '\\');
                    }
                    if ($taskClass !== null) {
                        $id = $this->factRecord('SCHEDULED_TASK_HANDLER_DECLARATION', $taskClass, $file, $node, ['handler_class' => $class], $context);
                        if ($id !== null) {
                            $method = isset($methods['run']) ? 'run' : (isset($methods['handle']) ? 'handle' : (isset($methods['__invoke']) ? '__invoke' : null));
                            $handler = ['task_class' => $taskClass, 'handler_class' => $class, 'method' => $method, 'fact_id' => $id, 'service_tag_fact_id' => $serviceTags[$class]['messenger.message_handler']['fact_id'] ?? null];
                            $taskHandlers[] = $handler;
                            $result['scheduled_task_handlers'][] = $handler;
                        }
                    } else {
                        $context->addUnresolved('DYNAMIC_SCHEDULED_TASK_HANDLER', $file, max(1, $node->getStartLine()), 'Scheduled task handler target is not a class constant in a supported message handler attribute.');
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\Migration\\MigrationStep')) {
                    $timestamp = $this->literalReturn($methods['getcreationtimestamp'] ?? null);
                    $ops = [];
                    $connections = [];
                    foreach ($node->getProperties() as $propertyGroup) {
                        if (!$propertyGroup->type instanceof Node\Name || strcasecmp(ltrim($this->resolved($propertyGroup->type), '\\'), 'Doctrine\\DBAL\\Connection') !== 0) {
                            continue;
                        }
                        foreach ($propertyGroup->props as $property) {
                            $connections[$property->name->toString()] = true;
                        }
                    }
                    foreach ($methods['__construct']->params ?? [] as $parameter) {
                        if ($parameter->flags === 0 || !$parameter->type instanceof Node\Name || strcasecmp(ltrim($this->resolved($parameter->type), '\\'), 'Doctrine\\DBAL\\Connection') !== 0 || !$parameter->var instanceof Expr\Variable || !is_string($parameter->var->name)) {
                            continue;
                        }
                        $connections[$parameter->var->name] = true;
                    }
                    foreach ($methods as $method) {
                        if (!in_array(strtolower($method->name->toString()), ['update', 'updatedestructive'], true)) {
                            continue;
                        }
                        foreach ($parser->descendants(array_values($method->stmts ?? [])) as $call) {
                            if (!$call instanceof Expr\MethodCall || !$call->name instanceof Node\Identifier || !$call->var instanceof Expr\PropertyFetch || !$call->var->name instanceof Node\Identifier || !isset($connections[$call->var->name->toString()])) {
                                continue;
                            }
                            $operation = strtolower($call->name->toString());
                            if (in_array($operation, ['executequery', 'executestatement', 'query'], true)) {
                                $sql = $call->args[0] ?? null;
                                if ($sql instanceof Node\Arg && $sql->value instanceof Scalar\String_ && preg_match('/^\s*(SELECT|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|TRUNCATE)\b/i', $sql->value->value, $match) === 1) {
                                    $ops[] = strtoupper($match[1]);
                                }
                            } elseif (in_array($operation, ['insert', 'update', 'delete'], true)) {
                                $ops[] = strtoupper($operation);
                            }
                        }
                    }
                    $id = $this->factRecord('MIGRATION_DECLARATION', $class, $file, $node, ['timestamp' => $timestamp, 'operations' => array_values(array_unique($ops))], $context);
                    if ($id !== null) {
                        $result['migrations'][] = ['class' => $class, 'creation_timestamp' => $timestamp, 'has_update' => isset($methods['update']), 'has_update_destructive' => isset($methods['updatedestructive']), 'operation_categories' => array_values(array_unique($ops)), 'fact_id' => $id];
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\DataAbstractionLayer\\EntityDefinition') || $this->hasParent($parents, 'Shopware\\Core\\Framework\\DataAbstractionLayer\\EntityExtension')) {
                    $kind = $this->hasParent($parents, 'Shopware\\Core\\Framework\\DataAbstractionLayer\\EntityDefinition') ? 'ENTITY_DEFINITION' : 'ENTITY_EXTENSION';
                    $entity = $this->literalReturn($methods['getentityname'] ?? null);
                    $definition = $methods['getdefinitionclass'] ?? null;
                    $definitionExpression = $definition !== null && count($definition->stmts ?? []) === 1 && $definition->stmts[0] instanceof Stmt\Return_ ? $definition->stmts[0]->expr : null;
                    $relatedClass = $definitionExpression instanceof Expr\ClassConstFetch && $definitionExpression->name instanceof Node\Identifier && strtolower($definitionExpression->name->toString()) === 'class' && $definitionExpression->class instanceof Node\Name ? $this->resolved($definitionExpression->class) : null;
                    $fields = [];
                    foreach ($parser->descendants(array_values($methods['definefields']->stmts ?? [])) as $fieldNode) {
                        if (!$fieldNode instanceof Expr\New_ || !$fieldNode->class instanceof Node\Name) {
                            continue;
                        }
                        $fieldType = basename(str_replace('\\', '/', $this->resolved($fieldNode->class)));
                        if (!in_array($fieldType, ['IdField', 'StringField', 'IntField', 'FloatField', 'BoolField', 'DateField', 'DateTimeField', 'JsonField', 'FkField', 'ManyToOneAssociationField', 'OneToManyAssociationField', 'ManyToManyAssociationField'], true)) {
                            continue;
                        }
                        $firstArgument = $fieldNode->args[0] ?? null;
                        $fieldName = $firstArgument instanceof Node\Arg ? $this->exprValue($firstArgument->value) : null;
                        if (!is_string($fieldName)) {
                            $context->addUnresolved('DYNAMIC_DAL_FIELD', $file, max(1, $fieldNode->getStartLine()), 'DAL field name is not a literal string.');
                            continue;
                        }
                        $fieldFact = $context->addFact('DAL_FIELD_DECLARATION', $fieldName, $file, max(1, $fieldNode->getStartLine()), max(1, $fieldNode->getEndLine()), ['field_type' => $fieldType, 'entity_class' => $class]);
                        if ($fieldFact !== null) {
                            $fields[] = ['name' => $fieldName, 'type' => $fieldType, 'fact_id' => $fieldFact->id];
                        }
                    }
                    $id = $this->factRecord('DAL_' . $kind, $entity ?? $class, $file, $node, ['class' => $class, 'entity' => $entity, 'related_definition' => $relatedClass], $context);
                    if ($id !== null) {
                        $result['dal'][] = ['kind' => $kind, 'class' => $class, 'entity_name' => $entity, 'related_definition_class' => $relatedClass, 'fields' => $fields, 'service_tag_fact_id' => $serviceTags[$class]['shopware.entity.definition']['fact_id'] ?? $serviceTags[$class]['shopware.entity.extension']['fact_id'] ?? null, 'fact_id' => $id];
                    }
                    if ($entity === null) {
                        $context->addUnresolved('DYNAMIC_DAL_ENTITY_NAME', $file, max(1, $node->getStartLine()), 'DAL entity relationship is not a literal return value.');
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\Plugin')) {
                    foreach (['install', 'postInstall', 'update', 'postUpdate', 'activate', 'deactivate', 'uninstall'] as $lifecycle) {
                        $method = $methods[strtolower($lifecycle)] ?? null;
                        if ($method === null) {
                            continue;
                        }
                        $calls = [];
                        foreach ($parser->descendants(array_values($method->stmts ?? [])) as $call) {
                            if ($call instanceof Expr\MethodCall && $call->name instanceof Node\Identifier) {
                                $calls[] = $call->name->toString();
                            }
                        }
                        $id = $this->factRecord('PLUGIN_LIFECYCLE_OVERRIDE', $lifecycle, $file, $method, ['class' => $class, 'visible_calls' => array_values(array_unique($calls))], $context);
                        if ($id !== null) {
                            $result['lifecycle'][] = ['class' => $class, 'method' => $lifecycle, 'visible_calls' => array_values(array_unique($calls)), 'fact_id' => $id];
                        }
                    }
                }
                $repositoryProperties = [];
                foreach ($node->getProperties() as $propertyGroup) {
                    $type = $propertyGroup->type;
                    if (!$type instanceof Node\Name || strcasecmp(ltrim($this->resolved($type), '\\'), 'Shopware\\Core\\Framework\\DataAbstractionLayer\\EntityRepository') !== 0) {
                        continue;
                    }
                    foreach ($propertyGroup->props as $property) {
                        $repositoryProperties[$property->name->toString()] = true;
                    }
                }
                foreach ($methods['__construct']->params ?? [] as $parameter) {
                    if ($parameter->flags === 0 || !$parameter->type instanceof Node\Name || strcasecmp(ltrim($this->resolved($parameter->type), '\\'), 'Shopware\\Core\\Framework\\DataAbstractionLayer\\EntityRepository') !== 0 || !$parameter->var instanceof Expr\Variable || !is_string($parameter->var->name)) {
                        continue;
                    }
                    $repositoryProperties[$parameter->var->name] = true;
                }
                foreach ($methods as $methodNode) {
                    foreach ($parser->descendants(array_values($methodNode->stmts ?? [])) as $call) {
                        if (!$call instanceof Expr\MethodCall || !$call->name instanceof Node\Identifier || !$call->var instanceof Expr\PropertyFetch || !$call->var->name instanceof Node\Identifier || !isset($repositoryProperties[$call->var->name->toString()])) {
                            continue;
                        }
                        $operation = strtolower($call->name->toString());
                        if (!in_array($operation, ['search', 'searchids', 'create', 'update', 'upsert', 'delete'], true)) {
                            continue;
                        }
                        $factId = $this->factRecord('DAL_REPOSITORY_OPERATION', $operation, $file, $call, ['class' => $class, 'method' => $methodNode->name->toString(), 'repository_property' => $call->var->name->toString()], $context);
                        if ($factId !== null) {
                            $result['dal'][] = ['kind' => 'REPOSITORY_OPERATION', 'class' => $class, 'method' => $methodNode->name->toString(), 'operation' => $operation, 'fact_id' => $factId];
                        }
                    }
                }
            }
        }
        foreach ($taskHandlers as $handler) {
            foreach ($result['scheduled_tasks'] as &$task) {
                if ($task['task_class'] === $handler['task_class']) {
                    $task['handler_classes'][] = $handler['handler_class'];
                    $task['handler_fact_ids'][] = $handler['fact_id'];
                }
            }
            unset($task);
        }
        foreach ($result as &$records) {
            usort($records, static fn (array $a, array $b): int => strcmp(json_encode($a, JSON_THROW_ON_ERROR), json_encode($b, JSON_THROW_ON_ERROR)));
        }
        unset($records);
        return $result;
    }

    /** @return array{controller: string, method: string, name: ?string, path: string, methods: list<string>, scope: ?array<mixed>, fact_id: string}|null */
    private function route(Node\Attribute $attribute, string $class, string $method, IndexedFile $file, PlatformAnalysisContext $context): ?array
    {
        $name = $this->namedOrPositional($attribute->args, 'name', 1);
        $path = $this->namedOrPositional($attribute->args, 'path', 0);
        $methods = $this->namedOrPositional($attribute->args, 'methods', 7);
        $scopeArg = $this->namedOrPositional($attribute->args, 'defaults', 4);
        $scopeValue = is_array($scopeArg) ? ($scopeArg['_routeScope'] ?? null) : null;
        $scope = is_array($scopeValue) && array_is_list($scopeValue) && array_filter($scopeValue, 'is_string') === $scopeValue ? $scopeValue : null;
        if ($scopeValue !== null && $scope === null) {
            $context->addUnresolved('DYNAMIC_ROUTE_SCOPE', $file, max(1, $attribute->getStartLine()), 'Route scope is not a literal string list.');
        }
        if (!is_string($path)) {
            $context->addUnresolved('DYNAMIC_ROUTE_DECLARATION', $file, max(1, $attribute->getStartLine()), 'Route path is not a literal string.');
            return null;
        }
        $id = $this->factRecord('ROUTE_DECLARATION', $path, $file, $attribute, ['controller' => $class, 'method' => $method, 'name' => $name, 'methods' => $methods, 'scope' => $scope], $context);
        return $id === null ? null : ['controller' => $class, 'method' => $method, 'name' => is_string($name) ? $name : null, 'path' => $path, 'methods' => is_array($methods) ? array_values(array_filter($methods, 'is_string')) : [], 'scope' => $scope, 'fact_id' => $id];
    }

    /** @param array{routes: list<array<string, mixed>>, route_imports: list<array<string, mixed>>, scheduled_task_handlers: list<array<string, mixed>>, commands: list<array<string, mixed>>, scheduled_tasks: list<array<string, mixed>>, migrations: list<array<string, mixed>>, dal: list<array<string, mixed>>, lifecycle: list<array<string, mixed>>} $result */
    private function xmlRoutes(IndexedFile $file, PlatformAnalysisContext $context, array &$result): void
    {
        $bytes = $file->sourceBytes();
        if (preg_match('/<!\\s*(?:DOCTYPE|ENTITY)\\b/i', $bytes) === 1 || preg_match('//u', $bytes) !== 1) {
            $context->addUnresolved('UNSAFE_OR_UNSUPPORTED_ROUTE_XML', $file, 1, 'Route XML with DTD/entity declarations or invalid UTF-8 is rejected.');
            return;
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            if (!$document->loadXML($bytes, LIBXML_NONET) || $document->documentElement?->localName !== 'routes' || $document->documentElement->namespaceURI !== 'http://symfony.com/schema/routing') {
                $context->addUnresolved('MALFORMED_OR_UNSUPPORTED_ROUTE_XML', $file, 1, 'Expected a Symfony routing routes document.');
                return;
            }
            foreach ($document->documentElement->childNodes as $child) {
                if (!$child instanceof \DOMElement || $child->namespaceURI !== $document->documentElement->namespaceURI) {
                    continue;
                }
                if ($child->localName === 'import') {
                    $resource = trim($child->getAttribute('resource'));
                    if ($resource === '' || str_contains($resource, '%') || str_starts_with($resource, '@')) {
                        $context->addUnresolved('DYNAMIC_ROUTE_IMPORT', $file, 1, 'Route import resource is not a literal local declaration.');
                        continue;
                    }
                    $fact = $context->addFact('ROUTE_IMPORT_DECLARATION', $resource, $file, 1, max(1, $file->lineCount), ['type' => $child->getAttribute('type') ?: null]);
                    if ($fact !== null) {
                        $result['route_imports'][] = ['resource' => $resource, 'type' => $child->getAttribute('type') ?: null, 'fact_id' => $fact->id];
                    }
                    continue;
                }
                if ($child->localName !== 'route') {
                    continue;
                }
                $id = trim($child->getAttribute('id'));
                $path = trim($child->getAttribute('path'));
                $controller = null;
                $method = null;
                $scope = null;
                foreach ($child->childNodes as $nested) {
                    if (!$nested instanceof \DOMElement || $nested->namespaceURI !== $child->namespaceURI || $nested->localName !== 'default') {
                        continue;
                    }
                    $key = $nested->getAttribute('key');
                    $value = trim($nested->textContent);
                    if ($key === '_controller' && preg_match('/^([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)::([A-Za-z_][A-Za-z0-9_]*)$/', $value, $match) === 1) {
                        $controller = ltrim($match[1], '\\');
                        $method = $match[2];
                    }
                    if ($key === '_routeScope') {
                        $scope = [$value];
                    }
                }
                if ($id === '' || $path === '') {
                    $context->addUnresolved('INCOMPLETE_ROUTE_XML_DECLARATION', $file, 1, 'XML route requires literal id and path attributes.');
                    continue;
                }
                $methods = preg_split('/\\s*,\\s*/', trim($child->getAttribute('methods')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $fact = $context->addFact('ROUTE_DECLARATION', $id, $file, 1, max(1, $file->lineCount), ['controller' => $controller, 'method' => $method, 'path' => $path, 'methods' => $methods, 'scope' => $scope]);
                if ($fact !== null) {
                    $result['routes'][] = ['controller' => $controller, 'method' => $method, 'name' => $id, 'path' => $path, 'methods' => $methods, 'scope' => $scope, 'fact_id' => $fact->id];
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /** @param array<string, mixed> $details */
    private function factRecord(string $kind, string $name, IndexedFile $file, Node $node, array $details, PlatformAnalysisContext $context): ?string
    {
        return $context->addFact($kind, $name, $file, max(1, $node->getStartLine()), max(1, $node->getEndLine()), $details)?->id;
    }
    private function resolved(Node\Name|Node\Identifier $name): string
    {
        $resolved = $name->getAttribute('resolvedName');
        return $resolved instanceof Node\Name ? ltrim($resolved->toString(), '\\') : ltrim($name->toString(), '\\');
    }
    /** @param list<string|null> $parents */
    private function hasParent(array $parents, string $expected): bool
    {
        return in_array($expected, $parents, true);
    }
    private function exprValue(Expr $expr): mixed
    {
        if ($expr instanceof Scalar\String_) {
            return $expr->value;
        } if ($expr instanceof Scalar\LNumber) {
            return $expr->value;
        } if ($expr instanceof Expr\ConstFetch && in_array(strtolower($expr->name->toString()), ['true', 'false', 'null'], true)) {
            return match (strtolower($expr->name->toString())) {
                'true' => true, 'false' => false, default => null
            };
        } if ($expr instanceof Expr\Array_) {
            $out = [];
            foreach ($expr->items as $item) {
                if ($item->unpack) {
                    return null;
                } $key = $item->key ? $this->exprValue($item->key) : count($out);
                $out[$key] = $this->exprValue($item->value);
            } return $out;
        } return null;
    }
    /** @param list<Node\Arg|Node\VariadicPlaceholder> $args */
    private function namedOrPositional(array $args, string $name, int $position): mixed
    {
        foreach ($args as $index => $arg) {
            if (!$arg instanceof Node\Arg) {
                return null;
            } if ($arg->name?->toString() === $name || ($arg->name === null && $index === $position)) {
                return $this->exprValue($arg->value);
            }
        } return null;
    }
    private function literalReturn(?Stmt\ClassMethod $method): mixed
    {
        if ($method === null || count($method->stmts ?? []) !== 1 || !$method->stmts[0] instanceof Stmt\Return_ || $method->stmts[0]->expr === null) {
            return null;
        } return $this->exprValue($method->stmts[0]->expr);
    }
    /** @param list<array<string, mixed>> $records */
    private function containsRecord(array $records, string $class, string $name): bool
    {
        foreach ($records as $record) {
            if (($record['class'] ?? null) === $class && ($record['name'] ?? null) === $name) {
                return true;
            }
        } return false;
    }

    /** @param list<array<string, mixed>> $services */
    private function autoconfigurationFactId(array $services, string $class): ?string
    {
        foreach ($services as $service) {
            if (($service['class'] ?? null) !== $class) {
                continue;
            }
            foreach ($service['registration_declarations'] as $registration) {
                if (($registration['kind'] ?? null) === 'AUTOCONFIGURATION') {
                    return $registration['fact_id'];
                }
            }
        }
        return null;
    }
}
