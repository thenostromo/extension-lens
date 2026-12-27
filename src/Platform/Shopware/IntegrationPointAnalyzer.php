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
        $taskHandlerSources = [];
        foreach ($services as $service) {
            foreach ($service['tags'] as $tag) {
                $serviceTags[$service['class'] ?? $service['id']][$tag['name']][] = $tag;
            }
        }
        $filesByPath = [];
        foreach ($files as $file) {
            $filesByPath[$file->path] = $file;
        }
        foreach ($serviceTags as $classTags) {
            foreach ($classTags as $declarations) {
                if (count($declarations) < 2) {
                    continue;
                }
                foreach ($declarations as $declaration) {
                    $declarationFile = $filesByPath[$declaration['path']] ?? null;
                    if ($declarationFile !== null) {
                        $context->addUnresolved('AMBIGUOUS_SERVICE_TAG_DECLARATIONS', $declarationFile, is_int($declaration['line'] ?? null) ? $declaration['line'] : 1, 'Multiple source declarations provide this service tag; no effective override order is inferred.');
                    }
                }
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
                        }
                    }
                }
                if ($this->hasParent($parents, 'Symfony\\Component\\Console\\Command\\Command')) {
                    $name = null;
                    $description = null;
                    $hasCommandAttribute = false;
                    $nameExpression = null;
                    foreach ($node->attrGroups as $group) {
                        foreach ($group->attrs as $attribute) {
                            if ($this->resolved($attribute->name) === 'Symfony\\Component\\Console\\Attribute\\AsCommand') {
                                $hasCommandAttribute = true;
                                $nameExpression = $this->findArgument($attribute->args, 'name', 0);
                                $descriptionExpression = $this->findArgument($attribute->args, 'description', 1);
                                $name = $nameExpression === null ? null : $this->exprValue($nameExpression);
                                $description = $descriptionExpression === null ? null : $this->exprValue($descriptionExpression);
                                if ($nameExpression !== null && !is_string($name)) {
                                    $context->addUnresolved('DYNAMIC_COMMAND_NAME', $file, max(1, $attribute->getStartLine()), 'AsCommand name is not a literal string.');
                                }
                                if ($descriptionExpression !== null && !is_string($description)) {
                                    $context->addUnresolved('DYNAMIC_COMMAND_DESCRIPTION', $file, max(1, $attribute->getStartLine()), 'AsCommand description is not a literal string.');
                                    $description = null;
                                }
                            }
                        }
                    }
                    $configure = $methods['configure'] ?? null;
                    foreach ($parser->descendants($configure === null ? [] : array_values($configure->stmts ?? [])) as $call) {
                        if (!$call instanceof Expr\MethodCall || !$call->name instanceof Node\Identifier || !$call->var instanceof Expr\Variable || $call->var->name !== 'this') {
                            continue;
                        }
                        $value = $this->callArgument($call->args, strtolower($call->name->toString()) === 'setdescription' ? 'description' : 'name', 0);
                        if (!$value instanceof Scalar\String_) {
                            if (strtolower($call->name->toString()) === 'setname' || strtolower($call->name->toString()) === 'setdescription') {
                                $context->addUnresolved('DYNAMIC_COMMAND_METADATA', $file, max(1, $call->getStartLine()), 'Command configure() metadata is not a literal string.');
                            }
                            continue;
                        }
                        if (strtolower($call->name->toString()) === 'setname') {
                            $name ??= $value->value;
                        }
                        if (strtolower($call->name->toString()) === 'setdescription') {
                            $description ??= $value->value;
                        }
                    }
                    $commandTag = $this->singleServiceTag($serviceTags, $class, 'console.command');
                    if ($commandTag !== null) {
                        $name ??= is_string($commandTag['attributes']['command'] ?? null) ? $commandTag['attributes']['command'] : null;
                        $description ??= is_string($commandTag['attributes']['description'] ?? null) ? $commandTag['attributes']['description'] : null;
                    }
                    if ($name === null && ($hasCommandAttribute || $configure !== null || $commandTag !== null)) {
                        $context->addUnresolved('DYNAMIC_COMMAND_NAME', $file, max(1, $node->getStartLine()), 'Command name could not be established from supported literal declarations.');
                    }
                    if ($name === '') {
                        $context->addUnresolved('INVALID_COMMAND_NAME', $file, max(1, $node->getStartLine()), 'Command name must be a non-empty literal string.');
                        $name = null;
                    }
                    if (is_string($name) && !$this->containsRecord($result['commands'], $class, $name)) {
                        $id = $this->factRecord('COMMAND_DECLARATION', $name, $file, $node, ['class' => $class, 'description' => $description], $context);
                        if ($id !== null) {
                            $result['commands'][] = ['class' => $class, 'name' => $name, 'description' => $description, 'handler' => isset($methods['execute']) ? 'execute' : (isset($methods['__invoke']) ? '__invoke' : null), 'fact_id' => $id, 'service_tag_fact_id' => $commandTag['fact_id'] ?? null];
                        }
                    } elseif ($name === null && $hasCommandAttribute && $nameExpression !== null) {
                        $context->addUnresolved('INVALID_COMMAND_NAME', $file, max(1, $node->getStartLine()), 'Command name must be a non-empty literal string.');
                    }
                }
                foreach ($node->attrGroups as $group) {
                    foreach ($group->attrs as $attribute) {
                        if ($this->resolved($attribute->name) === 'Symfony\\Component\\Console\\Attribute\\AsCommand' && !$this->hasParent($parents, 'Symfony\\Component\\Console\\Command\\Command')) {
                            $context->addUnresolved('UNSUPPORTED_COMMAND_CLASS', $file, max(1, $attribute->getStartLine()), 'AsCommand is not attached to a recognized Symfony Command subclass.');
                        }
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\MessageQueue\\ScheduledTask\\ScheduledTask')) {
                    $name = $this->literalReturn($methods['gettaskname'] ?? null);
                    $interval = $this->literalReturn($methods['getdefaultinterval'] ?? null);
                    $validName = is_string($name) && trim($name) !== '';
                    $validInterval = is_int($interval) && $interval > 0;
                    $id = $this->factRecord('SCHEDULED_TASK_DECLARATION', $validName ? $name : $class, $file, $node, ['class' => $class, 'interval' => $validInterval ? $interval : null], $context);
                    if ($id !== null) {
                        $result['scheduled_tasks'][] = ['task_class' => $class, 'technical_name' => is_string($name) && $name !== '' ? $name : null, 'default_interval_seconds' => is_int($interval) && $interval > 0 ? $interval : null, 'handler_classes' => [], 'service_tag_fact_id' => $this->singleServiceTag($serviceTags, $class, 'shopware.scheduled.task')['fact_id'] ?? null, 'fact_id' => $id];
                    }
                    if (!$validName || !$validInterval) {
                        $context->addUnresolved('DYNAMIC_SCHEDULED_TASK_METADATA', $file, max(1, $node->getStartLine()), 'Scheduled task name or interval is not a supported literal return.');
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\MessageQueue\\ScheduledTask\\ScheduledTaskHandler')) {
                    $taskTargets = [];
                    $hasHandlerAttribute = false;
                    foreach ($node->attrGroups as $group) {
                        foreach ($group->attrs as $attribute) {
                            if ($this->resolved($attribute->name) !== 'Symfony\\Component\\Messenger\\Attribute\\AsMessageHandler') {
                                continue;
                            }
                            $hasHandlerAttribute = true;
                            $handles = $this->findArgument($attribute->args, 'handles', 0);
                            if ($handles instanceof Expr\ClassConstFetch && $handles->name instanceof Node\Identifier && strtolower($handles->name->toString()) === 'class' && $handles->class instanceof Node\Name) {
                                $taskTargets[] = $this->resolved($handles->class);
                            } elseif ($handles !== null) {
                                $context->addUnresolved('DYNAMIC_SCHEDULED_TASK_HANDLER', $file, max(1, $attribute->getStartLine()), 'AsMessageHandler target is not a class constant.');
                            }
                        }
                    }
                    $handlerTag = $this->singleServiceTag($serviceTags, $class, 'messenger.message_handler');
                    if ($handlerTag !== null && isset($handlerTag['attributes']) && is_array($handlerTag['attributes']) && is_string($handlerTag['attributes']['handles'] ?? null) && $handlerTag['attributes']['handles'] !== '') {
                        $taskTargets[] = ltrim($handlerTag['attributes']['handles'], '\\');
                    }
                    $taskTargets = array_values(array_unique($taskTargets));
                    $taskClass = count($taskTargets) === 1 ? $taskTargets[0] : null;
                    if (count($taskTargets) > 1) {
                        $context->addUnresolved('AMBIGUOUS_SCHEDULED_TASK_HANDLER', $file, max(1, $node->getStartLine()), 'Attribute and service declarations identify different scheduled task classes.');
                    }
                    if ($taskClass !== null) {
                        $id = $this->factRecord('SCHEDULED_TASK_HANDLER_DECLARATION', $taskClass, $file, $node, ['handler_class' => $class], $context);
                        if ($id !== null) {
                            $method = isset($methods['run']) ? 'run' : null;
                            if ($method === null) {
                                $context->addUnresolved('UNSUPPORTED_SCHEDULED_TASK_HANDLER_METHOD', $file, max(1, $node->getStartLine()), 'Handler method is not a declared run() method in the supported Shopware convention.');
                            }
                            $handler = ['task_class' => $taskClass, 'handler_class' => $class, 'method' => $method, 'fact_id' => $id, 'service_tag_fact_id' => $this->singleServiceTag($serviceTags, $class, 'messenger.message_handler')['fact_id'] ?? null];
                            $taskHandlers[] = $handler;
                            $taskHandlerSources[] = [$taskClass, $file, max(1, $node->getStartLine())];
                            $result['scheduled_task_handlers'][] = $handler;
                        }
                    } else {
                        $context->addUnresolved('DYNAMIC_SCHEDULED_TASK_HANDLER', $file, max(1, $node->getStartLine()), $hasHandlerAttribute ? 'Scheduled task handler declaration is dynamic or ambiguous.' : 'Scheduled task handler target is not declared by a supported attribute or service tag.');
                    }
                }
                if ($this->hasParent($parents, 'Shopware\\Core\\Framework\\Migration\\MigrationStep')) {
                    $timestamp = $this->literalReturn($methods['getcreationtimestamp'] ?? null);
                    if (!(is_int($timestamp) && $timestamp > 0) && !(is_string($timestamp) && preg_match('/^[1-9][0-9]*$/D', $timestamp) === 1)) {
                        if (isset($methods['getcreationtimestamp'])) {
                            $context->addUnresolved('DYNAMIC_MIGRATION_TIMESTAMP', $file, max(1, $methods['getcreationtimestamp']->getStartLine()), 'Migration timestamp is not a positive integer or digit string literal.');
                        }
                        $timestamp = null;
                    }
                    $ops = [];
                    $connections = [];
                    foreach ($node->getProperties() as $propertyGroup) {
                        if (!$propertyGroup->type instanceof Node\Name || strcasecmp(ltrim($this->resolved($propertyGroup->type), '\\'), 'Doctrine\\DBAL\\Connection') !== 0) {
                            continue;
                        }
                        foreach ($propertyGroup->props as $property) {
                            $connections['property:' . $property->name->toString()] = true;
                        }
                    }
                    foreach ($methods as $method) {
                        if (!in_array(strtolower($method->name->toString()), ['update', 'updatedestructive'], true)) {
                            continue;
                        }
                        $methodConnections = $connections;
                        foreach ($method->params as $parameter) {
                            if ($parameter->type instanceof Node\Name && $this->isDbalConnectionType($parameter->type) && $parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                                $methodConnections['variable:' . $parameter->var->name] = true;
                            }
                        }
                        foreach ($this->nodesOutsideNestedScopes(array_values($method->stmts ?? [])) as $call) {
                            if (!$call instanceof Expr\MethodCall || $call->isFirstClassCallable() || !$call->name instanceof Node\Identifier || !$this->isConnectionReceiver($call->var, $methodConnections)) {
                                continue;
                            }
                            $operation = strtolower($call->name->toString());
                            if (in_array($operation, ['executequery', 'executestatement', 'query'], true)) {
                                $sql = $this->callArgument($call->args, 'sql', 0);
                                if ($sql instanceof Scalar\String_ && preg_match('/^\s*(SELECT|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|TRUNCATE)\b/i', $sql->value, $match) === 1) {
                                    $ops[] = strtoupper($match[1]);
                                } else {
                                    $context->addUnresolved('UNSUPPORTED_MIGRATION_DATABASE_OPERATION', $file, max(1, $call->getStartLine()), 'Database operation is dynamic or has no recognized literal SQL category.');
                                }
                            } elseif (in_array($operation, ['insert', 'update', 'delete'], true)) {
                                $ops[] = strtoupper($operation);
                            } else {
                                $context->addUnresolved('UNSUPPORTED_MIGRATION_DATABASE_OPERATION', $file, max(1, $call->getStartLine()), 'Database method call is outside the recognized operation subset.');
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
                    $fieldMethods = $kind === 'ENTITY_DEFINITION' ? ['definefields'] : ['extendfields'];
                    foreach ($fieldMethods as $fieldMethodName) {
                        $fieldMethod = $methods[$fieldMethodName] ?? null;
                        if ($fieldMethod === null) {
                            continue;
                        }
                        foreach ($this->nodesOutsideNestedScopes(array_values($fieldMethod->stmts ?? [])) as $fieldNode) {
                            if (!$fieldNode instanceof Expr\New_ || !$fieldNode->class instanceof Node\Name) {
                                continue;
                            }
                            $fieldType = $this->supportedFieldType($this->resolved($fieldNode->class));
                            if ($fieldType === null) {
                                continue;
                            }
                            $storageArgument = $fieldNode->args[0] ?? null;
                            $propertyArgument = $fieldNode->args[1] ?? null;
                            $storageName = $storageArgument instanceof Node\Arg ? $this->exprValue($storageArgument->value) : null;
                            $propertyName = $propertyArgument instanceof Node\Arg ? $this->exprValue($propertyArgument->value) : null;
                            if (!is_string($storageName) || $storageName === '' || !is_string($propertyName) || $propertyName === '') {
                                $context->addUnresolved('DYNAMIC_DAL_FIELD', $file, max(1, $fieldNode->getStartLine()), 'DAL field storage and property names must be literal strings.');
                                $storageName = is_string($storageName) ? $storageName : null;
                                $propertyName = is_string($propertyName) ? $propertyName : null;
                            }
                            $fieldFact = $context->addFact('DAL_FIELD_DECLARATION', $propertyName ?? $storageName ?? $fieldType, $file, max(1, $fieldNode->getStartLine()), max(1, $fieldNode->getEndLine()), ['field_type' => $fieldType, 'entity_class' => $class, 'storage_name' => $storageName, 'property_name' => $propertyName]);
                            if ($fieldFact !== null) {
                                $fields[] = ['storage_name' => $storageName, 'property_name' => $propertyName, 'type' => $fieldType, 'fact_id' => $fieldFact->id];
                            }
                        }
                    }
                    $id = $this->factRecord('DAL_' . $kind, $entity ?? $class, $file, $node, ['class' => $class, 'entity' => $entity, 'related_definition' => $relatedClass], $context);
                    if ($id !== null) {
                        $serviceTag = $this->singleServiceTag($serviceTags, $class, 'shopware.entity.definition')
                            ?? $this->singleServiceTag($serviceTags, $class, 'shopware.entity.extension');
                        $result['dal'][] = ['kind' => $kind, 'class' => $class, 'entity_name' => $entity, 'related_definition_class' => $relatedClass, 'fields' => $fields, 'service_tag_fact_id' => $serviceTag['fact_id'] ?? null, 'fact_id' => $id];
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
                    foreach ($this->nodesOutsideNestedScopes(array_values($methodNode->stmts ?? [])) as $call) {
                        if (!$call instanceof Expr\MethodCall || $call->isFirstClassCallable() || !$call->name instanceof Node\Identifier || !$call->var instanceof Expr\PropertyFetch || !$call->var->name instanceof Node\Identifier || !$call->var->var instanceof Expr\Variable || $call->var->var->name !== 'this' || !isset($repositoryProperties[$call->var->name->toString()])) {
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
        $handlersByTask = [];
        foreach ($taskHandlerSources as [$taskClass, $taskFile, $line]) {
            $handlersByTask[$taskClass][] = [$taskFile, $line];
        }
        foreach ($handlersByTask as $handlers) {
            if (count($handlers) < 2) {
                continue;
            }
            foreach ($handlers as [$handlerFile, $line]) {
                $context->addUnresolved('AMBIGUOUS_SCHEDULED_TASK_HANDLER', $handlerFile, $line, 'Multiple handler declarations target the same task; runtime dispatch behavior is not inferred.');
            }
        }
        foreach ($result as &$records) {
            usort($records, static fn (array $a, array $b): int => strcmp(json_encode($a, JSON_THROW_ON_ERROR), json_encode($b, JSON_THROW_ON_ERROR)));
        }
        unset($records);
        return $result;
    }

    /** @return array{controller: string, method: ?string, name: ?string, path: ?string, methods: list<string>, scope: ?array<mixed>, fact_id: string}|null */
    private function route(Node\Attribute $attribute, string $class, string $method, IndexedFile $file, PlatformAnalysisContext $context): ?array
    {
        $name = $this->namedOrPositional($attribute->args, 'name', 1);
        $path = $this->namedOrPositional($attribute->args, 'path', 0);
        $methods = $this->namedOrPositional($attribute->args, 'methods', 7);
        $scopeArg = $this->namedOrPositional($attribute->args, 'defaults', 4);
        $scopeValue = is_array($scopeArg) ? ($scopeArg['_routeScope'] ?? null) : null;
        $scope = is_array($scopeValue) && array_is_list($scopeValue) && array_filter($scopeValue, static fn (mixed $value): bool => is_string($value) && $value !== '') === $scopeValue ? $scopeValue : null;
        if ($scopeValue !== null && $scope === null) {
            $context->addUnresolved('DYNAMIC_ROUTE_SCOPE', $file, max(1, $attribute->getStartLine()), 'Route scope is not a literal string list.');
        }
        $pathArgument = $this->findArgument($attribute->args, 'path', 0);
        $nameArgument = $this->findArgument($attribute->args, 'name', 1);
        $methodsArgument = $this->findArgument($attribute->args, 'methods', 7);
        if ($pathArgument !== null && (!is_string($path) || str_contains($path, '%'))) {
            $context->addUnresolved('DYNAMIC_ROUTE_PATH', $file, max(1, $attribute->getStartLine()), 'Route path is dynamic or unsupported.');
            $path = null;
        }
        if ($nameArgument !== null && (!is_string($name) || str_contains($name, '%'))) {
            $context->addUnresolved('DYNAMIC_ROUTE_NAME', $file, max(1, $attribute->getStartLine()), 'Route name is dynamic or unsupported.');
            $name = null;
        }
        if ($methodsArgument !== null && $methods !== null) {
            if (is_string($methods)) {
                $methods = [$methods];
            }
            if (!is_array($methods) || !array_is_list($methods) || array_filter($methods, static fn (mixed $value): bool => !is_string($value) || preg_match('/^[A-Za-z]+$/D', $value) !== 1) !== []) {
                $context->addUnresolved('DYNAMIC_ROUTE_METHODS', $file, max(1, $attribute->getStartLine()), 'Route methods are not a literal method string or list.');
                $methods = null;
            }
        }
        $id = $this->factRecord('ROUTE_DECLARATION', is_string($name) && $name !== '' ? $name : (is_string($path) ? $path : $class), $file, $attribute, ['controller' => $class, 'method' => $method === '' ? null : $method, 'name' => $name, 'path' => $path, 'methods' => $methods, 'scope' => $scope], $context);
        return $id === null ? null : ['controller' => $class, 'method' => $method === '' ? null : $method, 'name' => is_string($name) ? $name : null, 'path' => is_string($path) ? $path : null, 'methods' => is_array($methods) ? array_values($methods) : [], 'scope' => $scope, 'fact_id' => $id];
    }

    /** @param array{routes: list<array<string, mixed>>, route_imports: list<array<string, mixed>>, scheduled_task_handlers: list<array<string, mixed>>, commands: list<array<string, mixed>>, scheduled_tasks: list<array<string, mixed>>, migrations: list<array<string, mixed>>, dal: list<array<string, mixed>>, lifecycle: list<array<string, mixed>>} $result */
    private function xmlRoutes(IndexedFile $file, PlatformAnalysisContext $context, array &$result): void
    {
        $document = ShopwareXml::load($file, $context);
        if ($document === null) {
            return;
        }
        if ($document->documentElement?->localName !== 'routes' || $document->documentElement->namespaceURI !== 'http://symfony.com/schema/routing') {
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
            $pathText = trim($child->getAttribute('path'));
            $path = $pathText === '' || str_contains($pathText, '%') || str_contains($pathText, '$') ? null : $pathText;
            $controller = null;
            $method = null;
            $scope = null;
            $controllerText = trim($child->getAttribute('controller'));
            if ($controllerText !== '' && preg_match('/^([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)::([A-Za-z_][A-Za-z0-9_]*)$/', $controllerText, $match) === 1) {
                $controller = ltrim($match[1], '\\');
                $method = $match[2];
            } elseif ($controllerText !== '') {
                $context->addUnresolved('DYNAMIC_ROUTE_CONTROLLER', $file, 1, 'XML route controller is not a literal class and method declaration.');
            }
            foreach ($child->childNodes as $nested) {
                if (!$nested instanceof \DOMElement || $nested->namespaceURI !== $child->namespaceURI || $nested->localName !== 'default') {
                    continue;
                }
                $key = $nested->getAttribute('key');
                $value = trim($nested->textContent);
                if ($key === '_controller' && preg_match('/^([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)::([A-Za-z_][A-Za-z0-9_]*)$/', $value, $match) === 1) {
                    $controller = ltrim($match[1], '\\');
                    $method = $match[2];
                } elseif ($key === '_controller' && $value !== '') {
                    $context->addUnresolved('DYNAMIC_ROUTE_CONTROLLER', $file, max(1, $nested->getLineNo()), 'XML route controller default is not a literal class and method declaration.');
                }
                if ($key === '_routeScope') {
                    if ($value === '' || str_contains($value, '%') || str_contains($value, '$')) {
                        $context->addUnresolved('DYNAMIC_ROUTE_SCOPE', $file, max(1, $nested->getLineNo()), 'XML route scope is dynamic or empty.');
                    } else {
                        $scope = [$value];
                    }
                }
            }
            if ($id === '' || str_contains($id, '%') || str_contains($id, '$') || $path === null) {
                $context->addUnresolved('INCOMPLETE_ROUTE_XML_DECLARATION', $file, 1, 'XML route requires literal id and path attributes.');
            }
            $methodsText = trim($child->getAttribute('methods'));
            if (str_contains($methodsText, '%') || str_contains($methodsText, '$')) {
                $context->addUnresolved('DYNAMIC_ROUTE_METHODS', $file, 1, 'XML route methods are dynamic.');
                $methodsText = '';
            }
            $methods = $methodsText === '' ? [] : (preg_split('/\\s*(?:,|\\|)\\s*/', $methodsText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
            $routeName = $id !== '' && !str_contains($id, '%') && !str_contains($id, '$') ? $id : null;
            $fact = $context->addFact('ROUTE_DECLARATION', $routeName ?? $path ?? 'XML route declaration', $file, 1, max(1, $file->lineCount), ['controller' => $controller, 'method' => $method, 'path' => $path, 'methods' => $methods, 'scope' => $scope]);
            if ($fact !== null) {
                $result['routes'][] = ['controller' => $controller, 'method' => $method, 'name' => $routeName, 'path' => $path, 'methods' => $methods, 'scope' => $scope, 'fact_id' => $fact->id];
            }
        }
    }

    private function isDbalConnectionType(Node\Name $type): bool
    {
        return strcasecmp(ltrim($this->resolved($type), '\\'), 'Doctrine\\DBAL\\Connection') === 0;
    }

    private function supportedFieldType(string $class): ?string
    {
        $prefix = 'Shopware\\Core\\Framework\\DataAbstractionLayer\\Field\\';
        if (!str_starts_with($class, $prefix)) {
            return null;
        }
        $type = substr($class, strlen($prefix));
        return in_array($type, ['IdField', 'StringField', 'IntField', 'FloatField', 'BoolField', 'DateField', 'DateTimeField', 'JsonField', 'FkField', 'ManyToOneAssociationField', 'OneToManyAssociationField', 'ManyToManyAssociationField'], true)
            ? $type
            : null;
    }

    /** @param array<string, true> $connections */
    private function isConnectionReceiver(Expr $receiver, array $connections): bool
    {
        if ($receiver instanceof Expr\Variable && is_string($receiver->name)) {
            return isset($connections['variable:' . $receiver->name]);
        }
        return $receiver instanceof Expr\PropertyFetch
            && $receiver->var instanceof Expr\Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier
            && isset($connections['property:' . $receiver->name->toString()]);
    }

    /** @param array<int|string, Node\Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder> $arguments */
    private function callArgument(array $arguments, string $name, int $position): ?Expr
    {
        $nextPosition = 0;
        foreach ($arguments as $argument) {
            if (!$argument instanceof Node\Arg) {
                return null;
            }
            if ($argument->name?->toString() === $name || ($argument->name === null && $nextPosition === $position)) {
                return $argument->value;
            }
            if ($argument->name === null) {
                ++$nextPosition;
            }
        }
        return null;
    }

    /**
     * Walks a method body while excluding closures, nested functions, and classes whose execution
     * does not establish a direct operation in the surrounding method.
     *
     * @param list<Node> $nodes
     * @return iterable<Node>
     */
    private function nodesOutsideNestedScopes(array $nodes): iterable
    {
        $stack = array_reverse($nodes);
        while ($stack !== []) {
            $node = array_pop($stack);
            if ($node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction || $node instanceof Stmt\Function_ || $node instanceof Stmt\ClassLike) {
                continue;
            }
            yield $node;
            foreach ($node->getSubNodeNames() as $name) {
                $value = $node->$name;
                if ($value instanceof Node) {
                    $stack[] = $value;
                } elseif (is_array($value)) {
                    foreach (array_reverse($value) as $child) {
                        if ($child instanceof Node) {
                            $stack[] = $child;
                        }
                    }
                }
            }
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
        } if ($expr instanceof Scalar\DNumber) {
            return is_finite($expr->value) ? $expr->value : null;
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
        $argument = $this->findArgument($args, $name, $position);
        return $argument === null ? null : $this->exprValue($argument);
    }

    /** @param list<Node\Arg|Node\VariadicPlaceholder> $args */
    private function findArgument(array $args, string $name, int $position): ?Expr
    {
        $nextPosition = 0;
        $found = null;
        foreach ($args as $arg) {
            if (!$arg instanceof Node\Arg) {
                return null;
            }
            if ($arg->name?->toString() === $name || ($arg->name === null && $nextPosition === $position)) {
                if ($found !== null) {
                    return null;
                }
                $found = $arg->value;
            }
            if ($arg->name === null) {
                ++$nextPosition;
            }
        }
        return $found;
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

    /**
     * Multiple declarations are preserved, but none is selected as an effective container tag.
     *
     * @param array<string, array<string, list<array<string, mixed>>>> $serviceTags
     * @return array<string, mixed>|null
     */
    private function singleServiceTag(array $serviceTags, string $class, string $tag): ?array
    {
        $matches = $serviceTags[$class][$tag] ?? [];
        return count($matches) === 1 ? $matches[0] : null;
    }
}
