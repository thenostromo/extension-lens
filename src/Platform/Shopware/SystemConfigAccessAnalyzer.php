<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;

/** Finds literal SystemConfigService calls only through properties with a statically confirmed type. */
final class SystemConfigAccessAnalyzer
{
    private const string SERVICE_TYPE = 'Shopware\\Core\\System\\SystemConfig\\SystemConfigService';
    private const array SUPPORTED_METHODS = ['get', 'getdomain', 'set', 'delete'];

    /** @param list<IndexedFile> $files
     *  @return list<array{method: string, key: string, path: string, line: int, fact_id: string}>
     */
    public function analyze(array $files, ShopwarePhpParser $parser, PlatformAnalysisContext $context): array
    {
        $result = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Php || ($nodes = $parser->parse($file)) === null) {
                continue;
            }
            foreach ($parser->descendants($nodes) as $class) {
                if (!$class instanceof Stmt\ClassLike) {
                    continue;
                }
                /** @var array<string, true> $properties */
                $properties = [];
                foreach ($class->stmts as $member) {
                    if ($member instanceof Stmt\Property && $this->isSystemConfigType($member->type)) {
                        foreach ($member->props as $property) {
                            $properties[$property->name->toString()] = true;
                        }
                    }
                    if ($member instanceof Stmt\ClassMethod && strtolower($member->name->toString()) === '__construct') {
                        foreach ($member->params as $parameter) {
                            if ($parameter->isPromoted() && $this->isSystemConfigType($parameter->type) && $parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                                $properties[$parameter->var->name] = true;
                            }
                        }
                    }
                }
                if ($properties === []) {
                    continue;
                }
                foreach ($class->stmts as $member) {
                    if (!$member instanceof Stmt\ClassMethod || $member->stmts === null) {
                        continue;
                    }
                    foreach ($this->methodNodes(array_values($member->stmts)) as $node) {
                        if (!$node instanceof Expr\MethodCall || $node->isFirstClassCallable() || !$node->name instanceof Node\Identifier) {
                            continue;
                        }
                        $method = $node->name->toString();
                        if (!in_array(strtolower($method), self::SUPPORTED_METHODS, true) || !$this->isInjectedProperty($node->var, $properties)) {
                            continue;
                        }
                        $argument = $this->keyArgument($node, strtolower($method));
                        if (!$argument instanceof Node\Scalar\String_ || trim($argument->value) === '') {
                            $context->addUnresolved('DYNAMIC_SYSTEM_CONFIG_KEY', $file, max(1, $node->getStartLine()), 'SystemConfigService key or domain argument is unsupported, ambiguous, or not a non-empty string literal.');
                            continue;
                        }
                        $fact = $context->addFact('SYSTEM_CONFIG_KEY_ACCESS', $argument->value, $file, max(1, $node->getStartLine()), max(1, $node->getEndLine()), ['method' => $method]);
                        if ($fact !== null) {
                            $result[] = ['method' => $method, 'key' => $argument->value, 'path' => $file->path, 'line' => max(1, $node->getStartLine()), 'fact_id' => $fact->id];
                        }
                    }
                }
            }
        }
        usort($result, static fn (array $a, array $b): int => [$a['path'], $a['line'], $a['key']] <=> [$b['path'], $b['line'], $b['key']]);

        return $result;
    }

    /** Selects the documented key/domain parameter without guessing positional layouts. */
    private function keyArgument(Expr\MethodCall $call, string $method): ?Expr
    {
        $parameter = $method === 'getdomain' ? 'domain' : 'key';
        $allowed = match ($method) {
            'get', 'getdomain', 'delete' => [$parameter, 'salesChannelId'],
            'set' => ['key', 'value', 'salesChannelId'],
            default => [],
        };
        $maximumPositionals = $method === 'set' ? 3 : 2;
        $selected = null;
        $sawNamed = false;
        foreach ($call->args as $index => $argument) {
            if (!$argument instanceof Node\Arg) {
                return null;
            }
            if ($argument->unpack) {
                return null;
            }
            if ($argument->name === null) {
                if ($sawNamed || $index >= $maximumPositionals) {
                    return null;
                }
                if ($index === 0) {
                    if ($selected !== null) {
                        return null;
                    }
                    $selected = $argument->value;
                }
                continue;
            }
            $sawNamed = true;
            $name = $argument->name->toString();
            if (!in_array($name, $allowed, true)) {
                return null;
            }
            if ($name === $parameter) {
                if ($selected !== null) {
                    return null;
                }
                $selected = $argument->value;
            }
        }

        return $selected;
    }

    /** @param array<string, true> $properties */
    private function isInjectedProperty(Expr $receiver, array $properties): bool
    {
        return $receiver instanceof Expr\PropertyFetch
            && $receiver->var instanceof Expr\Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier
            && isset($properties[$receiver->name->toString()]);
    }

    private function isSystemConfigType(?Node $type): bool
    {
        if (!$type instanceof Name) {
            return false;
        }
        $resolved = $type->getAttribute('resolvedName');
        $name = $resolved instanceof Name ? $resolved->toString() : $type->toString();

        return strcasecmp(ltrim($name, '\\'), self::SERVICE_TYPE) === 0;
    }

    /** @param list<Node> $nodes
     *  @return iterable<Node>
     */
    private function methodNodes(array $nodes): iterable
    {
        $stack = $nodes;
        while ($stack !== []) {
            $node = array_pop($stack);
            if ($node instanceof Stmt\ClassLike || $node instanceof Stmt\Function_) {
                continue;
            }
            yield $node;
            foreach ($node->getSubNodeNames() as $name) {
                $value = $node->$name;
                if ($value instanceof Node) {
                    $stack[] = $value;
                } elseif (is_array($value)) {
                    foreach ($value as $child) {
                        if ($child instanceof Node) {
                            $stack[] = $child;
                        }
                    }
                }
            }
        }
    }
}
