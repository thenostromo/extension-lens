<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

/** Extracts a bounded subset of Symfony ContainerConfigurator closure declarations without invoking them. */
final class PhpServiceAnalyzer
{
    private const string CONFIGURATOR = 'Symfony\\Component\\DependencyInjection\\Loader\\Configurator\\ContainerConfigurator';

    /** @var list<array<string, mixed>> */
    private array $services = [];

    /** @var array<string, array{kind: string, index?: int}> */
    private array $bindings = [];

    /** @var array{autowire: ?bool, autoconfigure: ?bool, tags: list<array<string, mixed>>} */
    private array $defaults = ['autowire' => null, 'autoconfigure' => null, 'tags' => []];

    /** @var array<int, array{kind: string, id: string, class: ?string, arguments: list<array{type: string, value: string|int|float|bool|null, key: ?string}>, tags: list<array<string, mixed>>, decorates: ?string, decoration_priority: ?int, autowire: ?bool, autoconfigure: ?bool, line: int, end_line: int, factory: bool, abstract: ?bool, safe_registration: bool}> */
    private array $definitions = [];


    /** @param list<IndexedFile> $files
     *  @return array{services: list<array<string, mixed>>, configuration_files: list<array{path: string, type: string, status: string}>}
     */
    public function analyze(array $files, ShopwarePhpParser $parser, PlatformAnalysisContext $context): array
    {
        $inventory = [];
        $this->services = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Php || basename(strtolower($file->path)) !== 'services.php') {
                continue;
            }
            $inventory[] = ['path' => $file->path, 'type' => 'PHP', 'status' => 'SUPPORTED_STATIC_SUBSET'];
            $this->definitions = [];
            $nodes = $parser->parse($file);
            if ($nodes === null) {
                $this->setInventoryStatus($inventory, count($inventory) - 1, $file->path, 'MALFORMED_OR_REJECTED');
                continue;
            }
            $closures = [];
            foreach ($nodes as $topLevel) {
                $statements = $topLevel instanceof Stmt\Namespace_ ? $topLevel->stmts : [$topLevel];
                foreach ($statements as $statement) {
                    if ($statement instanceof Stmt\Return_ && $statement->expr instanceof Expr\Closure && $this->isConfiguratorClosure($statement->expr)) {
                        $closures[] = $statement->expr;
                    }
                }
            }
            if ($closures === []) {
                $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_CONFIGURATION', $file, 1, 'Expected a returned closure with a ContainerConfigurator parameter.');
                $this->setInventoryStatus($inventory, count($inventory) - 1, $file->path, 'UNSUPPORTED_DECLARATIONS');
                continue;
            }
            foreach ($closures as $closure) {
                $this->bindings = [];
                $this->defaults = ['autowire' => null, 'autoconfigure' => null, 'tags' => []];
                if (count($closure->params) !== 1) {
                    $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_CONFIGURATION', $file, max(1, $closure->getStartLine()), 'Configurator closure must have exactly one parameter.');
                    continue;
                }
                $parameter = $closure->params[0]->var;
                if (!$parameter instanceof Expr\Variable || !is_string($parameter->name)) {
                    continue;
                }
                $this->bindings[$parameter->name] = ['kind' => 'container'];
                foreach ($closure->stmts ?? [] as $statement) {
                    if ($statement instanceof Stmt\If_ || $statement instanceof Stmt\Switch_ || $statement instanceof Stmt\Foreach_ || $statement instanceof Stmt\For_ || $statement instanceof Stmt\While_ || $statement instanceof Stmt\Do_ || $statement instanceof Stmt\TryCatch) {
                        $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_CONTROL_FLOW', $file, max(1, $statement->getStartLine()), 'Conditional or repeated service configuration is not evaluated.');
                        $this->bindings = [];
                        continue;
                    }
                    if ($statement instanceof Stmt\Expression) {
                        $this->evaluate($statement->expr, $file, $context);
                    } elseif ($statement instanceof Stmt\Return_ && $statement->expr !== null) {
                        $this->evaluate($statement->expr, $file, $context);
                    } else {
                        $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_STATEMENT', $file, max(1, $statement->getStartLine()), 'Only direct configurator assignments and fluent declarations are analyzed.');
                    }
                }
            }
            foreach ($this->definitions as $definition) {
                $line = $definition['line'];
                $kind = $definition['factory'] ? 'FACTORY' : 'SERVICE';
                $fact = $context->addFact('SERVICE_DECLARATION', $definition['id'], $file, $line, $definition['end_line'], ['service_kind' => $kind, 'class' => $definition['class'], 'abstract' => $definition['abstract']]);
                if ($fact === null) {
                    continue;
                }
                $tags = [];
                $registrationIds = [];
                $registrations = [];
                foreach ($definition['tags'] as $tag) {
                    $tagFact = $context->addFact('SERVICE_TAG_DECLARATION', $tag['name'], $file, $tag['line'], $tag['end_line'], ['service_id' => $definition['id'], 'attributes' => $tag['attributes']]);
                    if ($tagFact === null) {
                        continue;
                    }
                    $tags[] = ['name' => $tag['name'], 'attributes' => $tag['attributes'], 'fact_id' => $tagFact->id, 'path' => $file->path, 'line' => $tag['line']];
                    if ($tag['name'] === 'kernel.event_subscriber' && $definition['safe_registration']) {
                        $registrationIds[] = $tagFact->id;
                        $registrations[] = ['kind' => 'EXPLICIT_SERVICE_TAG', 'path' => $file->path, 'line' => $tag['line'], 'fact_id' => $tagFact->id];
                    }
                }
                if ($definition['autoconfigure'] === true && $definition['safe_registration']) {
                    $autoFact = $context->addFact('SERVICE_AUTOCONFIGURATION', $definition['id'], $file, $line, $definition['end_line'], ['enabled' => true]);
                    if ($autoFact !== null) {
                        $registrationIds[] = $autoFact->id;
                        $registrations[] = ['kind' => 'AUTOCONFIGURATION', 'path' => $file->path, 'line' => $line, 'fact_id' => $autoFact->id];
                    }
                }
                $this->services[] = ['id' => $definition['id'], 'kind' => $kind, 'class' => $definition['class'], 'alias_target' => null, 'factory' => null, 'abstract' => $definition['abstract'], 'autoconfigure' => $definition['autoconfigure'], 'arguments' => $definition['arguments'], 'tags' => $tags, 'decorates' => $definition['decorates'], 'decoration_priority' => $definition['decoration_priority'], 'path' => $file->path, 'line' => $line, 'fact_id' => $fact->id, 'registration_fact_ids' => $registrationIds, 'registration_declarations' => $registrations, 'source_format' => 'PHP', 'declaration_origin' => 'ContainerConfigurator closure', 'autowire' => $definition['autowire']];
            }
        }
        return ['services' => $this->services, 'configuration_files' => $inventory];
    }

    private function isConfiguratorClosure(Expr\Closure $closure): bool
    {
        $parameter = $closure->params[0] ?? null;
        if ($parameter === null || !$parameter->type instanceof Name) {
            return false;
        }
        $resolved = $parameter->type->getAttribute('resolvedName');
        $name = $resolved instanceof Name ? $resolved->toString() : $parameter->type->toString();
        return strcasecmp(ltrim($name, '\\'), self::CONFIGURATOR) === 0;
    }

    /** @return array{kind: string, index?: int, id?: string}|null */
    private function evaluate(Expr $expression, IndexedFile $file, PlatformAnalysisContext $context): ?array
    {
        if ($expression instanceof Expr\MethodCall && $expression->isFirstClassCallable()) {
            $context->addServiceUnresolved('FIRST_CLASS_SERVICE_CALLABLE', $file, max(1, $expression->getStartLine()), 'A first-class callable is not treated as a configurator invocation.');
            return null;
        }
        if ($expression instanceof Expr\Assign && $expression->var instanceof Expr\Variable && is_string($expression->var->name)) {
            $descriptor = $this->evaluate($expression->expr, $file, $context);
            if ($descriptor !== null) {
                $this->bindings[$expression->var->name] = $descriptor;
            } else {
                unset($this->bindings[$expression->var->name]);
                $context->addServiceUnresolved('AMBIGUOUS_PHP_SERVICE_BINDING', $file, max(1, $expression->getStartLine()), 'Variable binding was invalidated by an unsupported or dynamic assignment.');
            }
            return $descriptor;
        }
        if ($expression instanceof Expr\Variable && is_string($expression->name)) {
            return $this->bindings[$expression->name] ?? null;
        }
        if ($expression instanceof Expr\FuncCall && $this->isServiceReference($expression)) {
            $id = $this->stringArgument($this->argument($expression->args, 'id', 0));
            return $id === null ? null : ['kind' => 'reference', 'id' => $id];
        }
        if (!$expression instanceof Expr\MethodCall || !$expression->name instanceof Node\Identifier) {
            return null;
        }
        $receiver = $this->evaluate($expression->var, $file, $context);
        if ($receiver === null) {
            return null;
        }
        $name = strtolower($expression->name->toString());
        if ($receiver['kind'] === 'container' && $name === 'services') {
            if ($expression->args !== []) {
                $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_ARGUMENTS', $file, max(1, $expression->getStartLine()), 'services() does not support arguments in the analyzed subset.');
                return null;
            }
            return ['kind' => 'collection'];
        }
        if ($receiver['kind'] === 'collection' && $name === 'defaults') {
            if ($expression->args !== []) {
                $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_ARGUMENTS', $file, max(1, $expression->getStartLine()), 'defaults() does not support arguments in the analyzed subset.');
                return null;
            }
            return ['kind' => 'defaults'];
        }
        if (in_array($receiver['kind'], ['collection', 'defaults'], true) && $name === 'set') {
            $unsupportedShape = $this->hasUnsupportedArguments($expression->args, ['id', 'class'], 1);
            $idResolution = $this->argumentResolution($expression->args, 'id', 0);
            $classResolution = $this->argumentResolution($expression->args, 'class', 1);
            $id = $idResolution['status'] === 'RESOLVED' ? $this->staticName($idResolution['expression']) : null;
            $classExpression = $classResolution['status'] === 'RESOLVED' ? $classResolution['expression'] : null;
            $class = $this->staticName($classExpression);
            if ($idResolution['status'] !== 'RESOLVED' || $id === null) {
                $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_ID', $file, max(1, $expression->getStartLine()), 'ContainerConfigurator service ID is not a literal or class constant.');
                return null;
            }
            $classIsDynamic = $unsupportedShape || $classResolution['status'] === 'AMBIGUOUS'
                || ($classResolution['status'] === 'RESOLVED' && $class === null);
            if ($unsupportedShape) {
                $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_ARGUMENTS', $file, max(1, $expression->getStartLine()), 'Service set() contains arguments outside its supported ID and class parameters.');
            }
            if ($classIsDynamic || ($classResolution['status'] === 'OMITTED' && $class === null && !$this->isFqcn($id))) {
                $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_CLASS', $file, max(1, $expression->getStartLine()), 'Service class is not a literal class name.');
            }
            if (!$context->reserveIntermediate($file, max(1, $expression->getStartLine()))) {
                return null;
            }
            $index = count($this->definitions);
            $resolvedClass = $classResolution['status'] === 'OMITTED' && $this->isFqcn($id)
                ? ltrim($id, '\\')
                : $class;
            $this->definitions[$index] = ['kind' => 'SERVICE', 'id' => $id, 'class' => $resolvedClass, 'arguments' => [], 'tags' => [], 'decorates' => null, 'decoration_priority' => null, 'autowire' => $this->defaults['autowire'], 'autoconfigure' => $this->defaults['autoconfigure'], 'line' => max(1, $expression->getStartLine()), 'end_line' => max(1, $expression->getEndLine()), 'factory' => false, 'abstract' => false, 'safe_registration' => $resolvedClass !== null && !$classIsDynamic];
            foreach ($this->defaults['tags'] as $tag) {
                $this->definitions[$index]['tags'][] = $tag;
            }
            return ['kind' => 'service', 'index' => $index];
        }
        if (in_array($receiver['kind'], ['collection', 'defaults'], true) && $name === 'alias') {
            if ($this->hasUnsupportedArguments($expression->args, ['id', 'referencedId'], 1)) {
                $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_ARGUMENTS', $file, max(1, $expression->getStartLine()), 'Service alias contains arguments outside its supported ID parameters.');
                return null;
            }
            $id = $this->staticName($this->argument($expression->args, 'id', 0));
            $target = $this->staticName($this->argument($expression->args, 'referencedId', 1));
            if ($id === null || $target === null) {
                $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_ALIAS', $file, max(1, $expression->getStartLine()), 'ContainerConfigurator alias identifiers must be literal names.');
                return null;
            }
            if (!$context->reserveIntermediate($file, max(1, $expression->getStartLine()))) {
                return null;
            }
            $fact = $context->addFact('SERVICE_ALIAS_DECLARATION', $id, $file, max(1, $expression->getStartLine()), max(1, $expression->getEndLine()), ['target' => $target]);
            if ($fact !== null) {
                $this->services[] = ['id' => $id, 'kind' => 'ALIAS', 'class' => null, 'alias_target' => $target, 'factory' => null, 'autoconfigure' => null, 'arguments' => [], 'tags' => [], 'decorates' => null, 'decoration_priority' => null, 'path' => $file->path, 'line' => max(1, $expression->getStartLine()), 'fact_id' => $fact->id, 'registration_fact_ids' => [], 'registration_declarations' => [], 'source_format' => 'PHP', 'declaration_origin' => 'ContainerConfigurator alias'];
            }
            return null;
        }
        if ($receiver['kind'] === 'defaults') {
            $this->configure($receiver, $name, $expression, $file, $context);
            return $receiver;
        }
        if ($receiver['kind'] === 'service' && isset($receiver['index'])) {
            $this->configure($receiver, $name, $expression, $file, $context);
            $this->definitions[$receiver['index']]['end_line'] = max($this->definitions[$receiver['index']]['end_line'], $expression->getEndLine());
            return $receiver;
        }
        return null;
    }

    /** @param array{kind: string, index?: int, id?: string} $receiver */
    private function configure(array $receiver, string $method, Expr\MethodCall $call, IndexedFile $file, PlatformAnalysisContext $context): void
    {
        $serviceIndex = $receiver['index'] ?? null;
        $argumentNames = match ($method) {
            'autowire', 'autoconfigure' => ['enabled'],
            'abstract' => ['abstract'],
            'decorate' => ['id', 'renamedId', 'priority'],
            'tag' => ['name', 'attributes'],
            'arg' => ['key', 'value'],
            'args' => ['arguments'],
            default => [],
        };
        $maxPosition = match ($method) {
            'decorate' => 2,
            'tag', 'arg' => 1,
            'autowire', 'autoconfigure', 'abstract', 'args' => 0,
            default => -1,
        };
        if ($argumentNames !== [] && $this->hasUnsupportedArguments($call->args, $argumentNames, $maxPosition)) {
            if (in_array($method, ['autowire', 'autoconfigure'], true)) {
                if ($receiver['kind'] === 'defaults') {
                    $this->defaults[$method] = null;
                } elseif ($serviceIndex !== null && isset($this->definitions[$serviceIndex])) {
                    $this->definitions[$serviceIndex][$method] = null;
                }
            } elseif ($method === 'abstract' && $serviceIndex !== null && isset($this->definitions[$serviceIndex])) {
                $this->definitions[$serviceIndex]['abstract'] = null;
                $this->definitions[$serviceIndex]['safe_registration'] = false;
            }
            $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_ARGUMENTS', $file, max(1, $call->getStartLine()), 'Configurator method ' . $method . ' has an unsupported or ambiguous argument shape.');
            return;
        }
        if (in_array($method, ['factory', 'abstract'], true) && $receiver['kind'] === 'service' && $serviceIndex !== null && isset($this->definitions[$serviceIndex])) {
            $this->definitions[$serviceIndex]['safe_registration'] = false;
            if ($method === 'factory') {
                $this->definitions[$serviceIndex]['factory'] = true;
                $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_FACTORY', $file, max(1, $call->getStartLine()), 'PHP service factories are not resolved in this static subset.');
            } else {
                $abstract = $call->args === [] ? true : $this->booleanArgument($this->argument($call->args, 'abstract', 0));
                $this->definitions[$serviceIndex]['abstract'] = $abstract;
                if ($abstract !== false) {
                    $context->addServiceUnresolved('UNSUPPORTED_PHP_ABSTRACT_SERVICE', $file, max(1, $call->getStartLine()), 'Abstract service configuration is not used as subscriber registration evidence.');
                }
            }
            return;
        }
        if (in_array($method, ['autowire', 'autoconfigure'], true)) {
            $resolution = $this->argumentResolution($call->args, 'enabled', 0);
            $value = $resolution['status'] === 'OMITTED' && $call->args === []
                ? true
                : ($resolution['status'] === 'RESOLVED' ? $this->booleanArgument($resolution['expression']) : null);
            if ($value === null) {
                if ($receiver['kind'] === 'defaults') {
                    $this->defaults[$method] = null;
                } elseif ($serviceIndex !== null && isset($this->definitions[$serviceIndex])) {
                    $this->definitions[$serviceIndex][$method] = null;
                }
                $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_OPTION', $file, max(1, $call->getStartLine()), $method . ' setting is not a literal boolean.');
                return;
            }
            if ($receiver['kind'] === 'defaults') {
                $this->defaults[$method] = $value;
            } else {
                if ($serviceIndex === null) {
                    return;
                }
                $this->definitions[$serviceIndex][$method] = $value;
            }
            return;
        }
        if ($method === 'decorate' && $receiver['kind'] === 'service') {
            $targetResolution = $this->argumentResolution($call->args, 'id', 0);
            $priorityResolution = $this->argumentResolution($call->args, 'priority', 2);
            $target = $targetResolution['status'] === 'RESOLVED' ? $this->staticName($targetResolution['expression']) : null;
            $priorityValue = $priorityResolution['status'] === 'OMITTED'
                ? 0
                : ($priorityResolution['status'] === 'RESOLVED' ? $this->scalar($priorityResolution['expression']) : null);
            if ($target !== null && $serviceIndex !== null && is_int($priorityValue)) {
                if (isset($this->definitions[$serviceIndex])) {
                    $definition = $this->definitions[$serviceIndex];
                    $definition['decorates'] = $target;
                    $definition['decoration_priority'] = $priorityValue;
                    $this->definitions[$serviceIndex] = $definition;
                }
            } else {
                $context->addServiceUnresolved('DYNAMIC_PHP_DECORATION', $file, max(1, $call->getStartLine()), 'Decorated service ID or priority is dynamic or unsupported.');
            }
            return;
        }
        if ($method === 'tag' || $method === 'tags') {
            $nameResolution = $this->argumentResolution($call->args, 'name', 0);
            $name = $nameResolution['status'] === 'RESOLVED' ? $this->stringArgument($nameResolution['expression']) : null;
            if ($method === 'tag' && $name !== null) {
                $attributesResolution = $this->argumentResolution($call->args, 'attributes', 1);
                $attributes = $attributesResolution['status'] === 'OMITTED'
                    ? []
                    : ($attributesResolution['status'] === 'RESOLVED' ? $this->literalMap($attributesResolution['expression']) : null);
                $this->appendTag($receiver, $name, $attributes, $call, $file, $context);
                return;
            }
        }
        if ($method === 'arg' && $receiver['kind'] === 'service') {
            $keyResolution = $this->argumentResolution($call->args, 'key', 0);
            $valueResolution = $this->argumentResolution($call->args, 'value', 1);
            $key = $keyResolution['status'] === 'RESOLVED' ? $this->stringArgument($keyResolution['expression']) : null;
            $argument = $valueResolution['status'] === 'RESOLVED' ? $this->argumentValue($valueResolution['expression']) : null;
            if ($key !== null && $argument !== null && $serviceIndex !== null) {
                $this->definitions[$serviceIndex]['arguments'][] = ['type' => $argument[0], 'value' => $argument[1], 'key' => $key];
                return;
            }
        }
        if ($method === 'args' && $receiver['kind'] === 'service') {
            $arrayResolution = $this->argumentResolution($call->args, 'arguments', 0);
            $array = $arrayResolution['status'] === 'RESOLVED' ? $arrayResolution['expression'] : null;
            if ($array instanceof Expr\Array_ && $serviceIndex !== null) {
                foreach ($array->items as $item) {
                    if (!$context->reserveIntermediate($file, max(1, $item->getStartLine()))) {
                        break;
                    }
                    if ($item->unpack || ($item->key !== null && !$item->key instanceof Scalar\String_ && !$item->key instanceof Scalar\LNumber)) {
                        $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_ARGUMENT', $file, max(1, $item->getStartLine()), 'Unpacked arguments and computed argument keys are not interpreted.');
                        continue;
                    }
                    $value = $this->argumentValue($item->value);
                    if ($value === null) {
                        $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_ARGUMENT', $file, max(1, $item->getStartLine()), 'Service argument is not a scalar literal or static service reference.');
                        continue;
                    }
                    $key = $item->key instanceof Scalar\String_ ? $item->key->value : ($item->key instanceof Scalar\LNumber ? $item->key->value : null);
                    $this->definitions[$serviceIndex]['arguments'][] = ['type' => $value[0], 'value' => $value[1], 'key' => is_string($key) ? $key : null];
                }
                return;
            }
        }
        $context->addServiceUnresolved('UNSUPPORTED_PHP_SERVICE_METHOD', $file, max(1, $call->getStartLine()), 'Configurator method ' . $method . ' is not in the supported static subset.');
    }

    /** @param array{kind: string, index?: int, id?: string} $receiver
     *  @param array<int|string, string|int|float|bool|null>|null $attributes
     */
    private function appendTag(array $receiver, string $name, ?array $attributes, Expr\MethodCall $call, IndexedFile $file, PlatformAnalysisContext $context): void
    {
        if ($attributes === null) {
            $context->addServiceUnresolved('DYNAMIC_PHP_SERVICE_TAG', $file, max(1, $call->getStartLine()), 'Tag attributes are not a literal scalar map.');
            return;
        }
        if (!$context->reserveIntermediate($file, max(1, $call->getStartLine()))) {
            return;
        }
        $tag = ['name' => $name, 'attributes' => $attributes, 'line' => max(1, $call->getStartLine()), 'end_line' => max(1, $call->getEndLine())];
        if ($receiver['kind'] === 'defaults') {
            $this->defaults['tags'][] = $tag;
        } elseif ($receiver['kind'] === 'service') {
            if (isset($receiver['index'])) {
                $this->definitions[$receiver['index']]['tags'][] = $tag;
            }
        }
    }

    /** @return array{string, string|int|float|bool|null}|null */
    private function argumentValue(?Expr $expression): ?array
    {
        if ($expression instanceof Expr\FuncCall && $this->isServiceReference($expression)) {
            $id = $this->staticName($this->argument($expression->args, 'id', 0));
            return $id === null ? null : ['service', $id];
        }
        if ($expression instanceof Expr\ClassConstFetch) {
            $name = $this->staticName($expression);
            return $name === null ? null : ['value', $name];
        }
        $value = $this->scalar($expression);
        if ($expression instanceof Expr\ConstFetch && !in_array(strtolower($expression->name->toString()), ['true', 'false', 'null'], true)) {
            return null;
        }
        return $value === null && !$expression instanceof Expr\ConstFetch ? null : ['value', $value];
    }

    private function staticName(?Expr $expression): ?string
    {
        if ($expression instanceof Node\Scalar\String_) {
            return trim($expression->value) !== '' ? $expression->value : null;
        }
        if ($expression instanceof Expr\ClassConstFetch && $expression->name instanceof Node\Identifier && strtolower($expression->name->toString()) === 'class' && $expression->class instanceof Name) {
            $resolved = $expression->class->getAttribute('resolvedName');
            return $resolved instanceof Name ? $resolved->toString() : ltrim($expression->class->toString(), '\\');
        }
        return null;
    }

    private function isServiceReference(Expr\FuncCall $call): bool
    {
        if (!$call->name instanceof Name || $call->isFirstClassCallable()) {
            return false;
        }
        $resolved = $call->name->getAttribute('resolvedName');
        return $resolved instanceof Name
            && strcasecmp(ltrim($resolved->toString(), '\\'), 'Symfony\\Component\\DependencyInjection\\Loader\\Configurator\\service') === 0;
    }

    private function scalar(?Expr $expression): string|int|float|bool|null
    {
        if ($expression instanceof Expr\UnaryMinus || $expression instanceof Expr\UnaryPlus) {
            $number = $this->scalar($expression->expr);
            if ((is_int($number) || is_float($number)) && (!is_float($number) || is_finite($number))) {
                $signed = $expression instanceof Expr\UnaryMinus ? -$number : +$number;
                return $signed;
            }
            return null;
        }
        return match (true) {
            $expression instanceof Node\Scalar\String_ => $expression->value,
            $expression instanceof Node\Scalar\Int_ => $expression->value,
            $expression instanceof Node\Scalar\Float_ => $this->finiteFloat($expression->value),
            $expression instanceof Expr\ConstFetch && strtolower($expression->name->toString()) === 'true' => true,
            $expression instanceof Expr\ConstFetch && strtolower($expression->name->toString()) === 'false' => false,
            $expression instanceof Expr\ConstFetch && strtolower($expression->name->toString()) === 'null' => null,
            default => null,
        };
    }

    private function finiteFloat(mixed $value): ?float
    {
        return is_float($value) && is_finite($value) ? $value : null;
    }

    /** @return array<int|string, string|int|float|bool|null>|null */
    private function literalMap(?Expr $expression): ?array
    {
        if (!$expression instanceof Expr\Array_) {
            return null;
        }
        if (count($expression->items) > 1000) {
            return null;
        }
        $result = [];
        foreach ($expression->items as $item) {
            if ($item->unpack || ($item->key !== null && !$item->key instanceof Node\Scalar\String_ && !$item->key instanceof Node\Scalar\Int_)) {
                return null;
            }
            $key = $item->key instanceof Node\Scalar\String_ || $item->key instanceof Node\Scalar\Int_ ? $item->key->value : count($result);
            $value = $item->value instanceof Expr\ClassConstFetch ? $this->staticName($item->value) : $this->scalar($item->value);
            if (($value === null && !$item->value instanceof Expr\ConstFetch)
                || ($item->value instanceof Expr\ConstFetch && !in_array(strtolower($item->value->name->toString()), ['true', 'false', 'null'], true))) {
                return null;
            }
            $result[$key] = $value;
        }
        return $result;
    }

    private function stringArgument(?Expr $expression): ?string
    {
        return $expression instanceof Node\Scalar\String_ && trim($expression->value) !== '' ? $expression->value : $this->staticName($expression);
    }

    private function booleanArgument(?Expr $expression): ?bool
    {
        $value = $this->scalar($expression);
        return is_bool($value) ? $value : null;
    }

    /**
     * Keeps a missing argument distinct from unpacked or duplicate arguments, which cannot safely
     * be interpreted as omitted configuration values.
     *
     * @param array<int|string, Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder> $arguments
     * @return array{status: 'OMITTED'|'RESOLVED'|'AMBIGUOUS', expression: ?Expr}
     */
    private function argumentResolution(array $arguments, string $name, int $position): array
    {
        $nextPosition = 0;
        $found = null;
        $provided = false;
        foreach ($arguments as $argument) {
            if (!$argument instanceof Arg || $argument->unpack) {
                return ['status' => 'AMBIGUOUS', 'expression' => null];
            }
            $matchesName = $argument->name?->toString() === $name;
            $matchesPosition = $argument->name === null && $nextPosition === $position;
            if ($matchesName || $matchesPosition) {
                if ($provided) {
                    return ['status' => 'AMBIGUOUS', 'expression' => null];
                }
                $provided = true;
                $found = $argument->value;
            }
            if ($argument->name === null) {
                ++$nextPosition;
            }
        }
        return $provided
            ? ['status' => 'RESOLVED', 'expression' => $found]
            : ['status' => 'OMITTED', 'expression' => null];
    }

    /** @param array<int|string, Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder> $arguments
     *  @param list<string> $allowedNames
     */
    private function hasUnsupportedArguments(array $arguments, array $allowedNames, int $maxPosition): bool
    {
        $position = 0;
        $namedArgumentSeen = false;
        foreach ($arguments as $argument) {
            if (!$argument instanceof Arg || $argument->unpack) {
                return true;
            }
            if ($argument->name !== null) {
                $namedArgumentSeen = true;
                if (!in_array($argument->name->toString(), $allowedNames, true)) {
                    return true;
                }
                continue;
            }
            if ($namedArgumentSeen || $position > $maxPosition) {
                return true;
            }
            ++$position;
        }
        return false;
    }

    /** @param array<int|string, Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder> $arguments */
    private function argument(array $arguments, string $name, int $position): ?Expr
    {
        $resolution = $this->argumentResolution($arguments, $name, $position);
        return $resolution['status'] === 'RESOLVED' ? $resolution['expression'] : null;
    }

    private function isFqcn(string $id): bool
    {
        return preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)+$/', $id) === 1;
    }

    /** @param list<array{path: string, type: string, status: string}> $inventory */
    private function setInventoryStatus(array &$inventory, int $index, string $path, string $status): void
    {
        $inventory[$index] = ['path' => $path, 'type' => 'PHP', 'status' => $status];
    }
}
