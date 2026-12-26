<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\EvidenceFactory;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Source\IndexedFile;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeVisitorAbstract;

/**
 * Converts PHP parser nodes into bounded direct syntax facts and source evidence.
 *
 * The visitor records names only when the parser can resolve them statically. Ambiguous or
 * dynamic references become unresolved entries; first-class callables remain references rather
 * than being represented as invocations. The class/callable stacks define attribute ownership.
 */
final class PhpFactVisitor extends NodeVisitorAbstract
{
    /** @var list<Fact> */
    private array $facts = [];

    /** @var list<Evidence> */
    private array $evidence = [];

    /** @var list<UnresolvedReference> */
    private array $unresolved = [];

    /** @var list<string> */
    private array $classStack = [];

    /** @var list<string> */
    private array $callableStack = [];

    private bool $factsLimited = false;
    private bool $unresolvedLimited = false;

    /**
     * @param int $maxFacts Maximum facts to retain for this visitor; zero disables fact output.
     * @param int $maxUnresolved Maximum unresolved references to retain; zero disables that output.
     */
    public function __construct(
        private readonly IndexedFile $source,
        private readonly EvidenceFactory $evidenceFactory,
        private readonly int $maxFacts,
        private readonly int $maxUnresolved,
    ) {
    }

    public function enterNode(Node $node): ?int
    {
        if ($node instanceof Stmt\Use_ || $node instanceof Stmt\GroupUse) {
            $this->recordImports($node);
        }

        if ($node instanceof Stmt\Namespace_ && $node->name !== null) {
            $this->addFact('NAMESPACE', $node->name->toString(), $node, ['resolution' => 'STATIC']);
        }

        if ($node instanceof Stmt\ClassLike) {
            $name = $this->declarationName($node);
            $this->classStack[] = $name;
            $kind = match (true) {
                $node instanceof Stmt\Class_ => 'CLASS',
                $node instanceof Stmt\Interface_ => 'INTERFACE',
                $node instanceof Stmt\Trait_ => 'TRAIT',
                $node instanceof Stmt\Enum_ => 'ENUM',
                default => throw new \LogicException('Unsupported class-like node.'),
            };
            $this->addFact($kind, $name, $node, [
                'original_name' => $node->name?->toString(),
                'resolved_name' => $name,
                'resolution' => 'STATIC',
            ]);
            $this->recordAttributes($node, $kind, $name);

            if ($node instanceof Stmt\Class_ && $node->extends !== null) {
                $this->addResolvedNameFact('INHERITANCE', $node->extends, ['owner' => $name, 'relation' => 'extends']);
            }
            if ($node instanceof Stmt\Interface_) {
                foreach ($node->extends as $parent) {
                    $this->addResolvedNameFact('INHERITANCE', $parent, ['owner' => $name, 'relation' => 'extends']);
                }
            }
            if ($node instanceof Stmt\Class_ || $node instanceof Stmt\Enum_) {
                foreach ($node->implements as $interface) {
                    $this->addResolvedNameFact('IMPLEMENTS', $interface, ['owner' => $name]);
                }
            }
        }

        if ($node instanceof Stmt\TraitUse) {
            foreach ($node->traits as $trait) {
                $this->addResolvedNameFact('TRAIT_USE', $trait, ['owner' => $this->currentClass()]);
            }
        }

        if ($node instanceof Stmt\ClassMethod) {
            $owner = $this->currentClass() . '::' . $node->name->toString();
            $this->callableStack[] = $owner;
            $this->addFact('METHOD', $node->name->toString(), $node, ['owner' => $this->currentClass()]);
            $this->recordAttributes($node, 'METHOD', $owner);
        } elseif ($node instanceof Stmt\Function_) {
            $name = $this->declarationName($node);
            $this->callableStack[] = $name;
            $this->addFact('FUNCTION', $name, $node, [
                'original_name' => $node->name->toString(),
                'resolved_name' => $name,
                'resolution' => 'STATIC',
            ]);
            $this->recordAttributes($node, 'FUNCTION', $name);
        } elseif ($node instanceof Stmt\Property) {
            $owner = $this->currentClass() . '::$' . implode(',', array_map(static fn (Stmt\PropertyProperty $property): string => $property->name->toString(), $node->props));
            $this->recordAttributes($node, 'PROPERTY', $owner);
        } elseif ($node instanceof Stmt\ClassConst) {
            $this->recordAttributes($node, 'CLASS_CONSTANT', $this->currentClass());
        } elseif ($node instanceof Stmt\EnumCase) {
            $this->recordAttributes($node, 'ENUM_CASE', $this->currentClass() . '::' . $node->name->toString());
        } elseif ($node instanceof Node\Param) {
            $owner = $this->currentCallable() . '($' . ($node->var instanceof Expr\Variable && is_string($node->var->name) ? $node->var->name : '?') . ')';
            $this->recordAttributes($node, 'PARAMETER', $owner);
        }

        if ($node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_) {
            return null;
        }

        if ($node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_ || $node instanceof Stmt\Else_ || $node instanceof Stmt\Switch_ || $node instanceof Stmt\Case_ || $node instanceof Expr\Match_ || $node instanceof Expr\Ternary) {
            $this->addFact('CONDITION', $node->getType(), $node);
        }

        $this->visitCall($node);

        return null;
    }

    public function leaveNode(Node $node): ?int
    {
        if ($node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_) {
            array_pop($this->callableStack);
        }
        if ($node instanceof Stmt\ClassLike) {
            array_pop($this->classStack);
        }

        return null;
    }

    /** @return list<Fact> */
    public function facts(): array
    {
        return $this->facts;
    }

    /** @return list<Evidence> */
    public function evidence(): array
    {
        return $this->evidence;
    }

    /** @return list<UnresolvedReference> */
    public function unresolved(): array
    {
        return $this->unresolved;
    }

    public function factsLimited(): bool
    {
        return $this->factsLimited;
    }

    public function unresolvedLimited(): bool
    {
        return $this->unresolvedLimited;
    }

    private function recordImports(Stmt\Use_|Stmt\GroupUse $statement): void
    {
        $prefix = $statement instanceof Stmt\GroupUse ? $statement->prefix : null;
        foreach ($statement->uses as $use) {
            $name = $prefix === null ? $use->name : Name::concat($prefix, $use->name);
            if ($name === null) {
                $this->addUnresolved('AMBIGUOUS_IMPORT_NAME', $use, 'The import name could not be concatenated statically.', $use->name->toString(), 'AMBIGUOUS');

                continue;
            }
            $type = $statement->type | $use->type;
            $kind = match ($type) {
                Stmt\Use_::TYPE_FUNCTION => 'IMPORT_FUNCTION',
                Stmt\Use_::TYPE_CONSTANT => 'IMPORT_CONSTANT',
                default => 'IMPORT_CLASS',
            };
            $this->addFact($kind, $name->toString(), $use, [
                'original_name' => $name->toString(),
                'resolved_name' => $name->toString(),
                'alias' => $use->getAlias()->toString(),
                'resolution' => 'STATIC',
            ]);
        }
    }

    /** @param array<string, string|null> $details */
    private function addResolvedNameFact(string $kind, Name $node, array $details = []): void
    {
        $resolvedName = $node->getAttribute('resolvedName');
        if (!$resolvedName instanceof Name) {
            $this->addUnresolved('AMBIGUOUS_NAME', $node, 'NameResolver did not produce a unique static name.', $node->toString(), 'AMBIGUOUS');

            return;
        }

        $this->addFact($kind, $resolvedName->toString(), $node, $details + [
            'original_name' => $node->toString(),
            'resolved_name' => $resolvedName->toString(),
            'resolution' => 'STATIC',
        ]);
    }

    private function visitCall(Node $node): void
    {
        if ($node instanceof Expr\FuncCall) {
            if ($node->isFirstClassCallable()) {
                $this->recordFunctionReference($node, 'FUNCTION_CALLABLE_REFERENCE');

                return;
            }
            $this->recordFunctionReference($node, 'FUNCTION_CALL');

            return;
        }

        if ($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall) {
            if ($node->name instanceof Identifier) {
                $kind = $node instanceof Expr\NullsafeMethodCall ? 'NULLSAFE_METHOD_CALL' : 'METHOD_CALL';
                if ($node->isFirstClassCallable()) {
                    $kind = 'METHOD_CALLABLE_REFERENCE';
                }
                $this->addFact($kind, $node->name->toString(), $node, ['resolution' => 'STATIC']);
            } else {
                $kind = $node->isFirstClassCallable() ? 'DYNAMIC_METHOD_CALLABLE_REFERENCE' : 'DYNAMIC_METHOD_CALL';
                $this->addUnresolved($kind, $node, 'The method name is not statically determined.');
            }

            return;
        }

        if ($node instanceof Expr\StaticCall) {
            $className = $node->class instanceof Name ? $node->class->getAttribute('resolvedName') : null;
            $methodName = $node->name instanceof Identifier ? $node->name->toString() : null;
            if ($node->isFirstClassCallable()) {
                if ($className instanceof Name && $methodName !== null) {
                    $this->addFact('STATIC_METHOD_CALLABLE_REFERENCE', $className->toString() . '::' . $methodName, $node, [
                        'original_class_name' => $node->class->toString(),
                        'resolved_class_name' => $className->toString(),
                        'original_name' => $methodName,
                        'resolved_name' => $methodName,
                        'resolution' => 'STATIC',
                    ]);
                } else {
                    $this->addUnresolved('DYNAMIC_STATIC_METHOD_CALLABLE_REFERENCE', $node, 'The callable reference name is not statically determined.');
                }

                return;
            }
            if ($className instanceof Name && $methodName !== null) {
                $this->addFact('STATIC_METHOD_CALL', $className->toString() . '::' . $methodName, $node, [
                    'original_class_name' => $node->class->toString(),
                    'resolved_class_name' => $className->toString(),
                    'original_name' => $methodName,
                    'resolved_name' => $methodName,
                    'resolution' => 'STATIC',
                ]);
            } else {
                $this->addUnresolved('DYNAMIC_STATIC_METHOD_CALL', $node, 'The static call name is not statically determined.');
            }
        }
    }

    private function recordFunctionReference(Expr\FuncCall $node, string $kind): void
    {
        if (!$node->name instanceof Name) {
            $this->addUnresolved('DYNAMIC_FUNCTION_CALL', $node, 'The function name is not statically determined.');

            return;
        }

        $resolvedName = $node->name->getAttribute('resolvedName');
        if (!$resolvedName instanceof Name) {
            $unresolvedKind = $kind === 'FUNCTION_CALLABLE_REFERENCE' ? 'AMBIGUOUS_FUNCTION_CALLABLE_REFERENCE' : 'AMBIGUOUS_FUNCTION_NAME';
            $this->addUnresolved($unresolvedKind, $node, 'An unqualified namespaced function may resolve to the namespace or global function.', $node->name->toString(), 'AMBIGUOUS');

            return;
        }

        $this->addFact($kind, $resolvedName->toString(), $node, [
            'original_name' => $node->name->toString(),
            'resolved_name' => $resolvedName->toString(),
            'resolution' => 'STATIC',
        ]);
    }

    private function recordAttributes(Node $node, string $ownerKind, ?string $owner): void
    {
        if (!property_exists($node, 'attrGroups')) {
            return;
        }
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $resolvedName = $attribute->name->getAttribute('resolvedName');
                if (!$resolvedName instanceof Name) {
                    $this->addUnresolved('AMBIGUOUS_ATTRIBUTE_NAME', $attribute, 'NameResolver did not produce a unique static attribute name.', $attribute->name->toString(), 'AMBIGUOUS');

                    continue;
                }
                $this->addFact('ATTRIBUTE', $resolvedName->toString(), $attribute, [
                    'owner_kind' => $ownerKind,
                    'owner' => $owner,
                    'original_name' => $attribute->name->toString(),
                    'resolved_name' => $resolvedName->toString(),
                    'resolution' => 'STATIC',
                ]);
            }
        }
    }

    /** @param array<string, string|null> $details */
    private function addFact(string $kind, string $name, Node $node, array $details = []): void
    {
        if (count($this->facts) >= $this->maxFacts) {
            $this->factsLimited = true;

            return;
        }
        $startLine = max(1, $node->getStartLine());
        $endLine = max($startLine, $node->getEndLine());
        [$fact, $evidence] = $this->evidenceFactory->create($this->source, $kind, $name, $startLine, $endLine, $details);
        $this->facts[] = $fact;
        $this->evidence[] = $evidence;
    }

    private function addUnresolved(string $kind, Node $node, string $reason, ?string $originalName = null, string $resolution = 'DYNAMIC'): void
    {
        if (count($this->unresolved) >= $this->maxUnresolved) {
            $this->unresolvedLimited = true;

            return;
        }
        $this->unresolved[] = new UnresolvedReference($kind, $this->source->path, max(1, $node->getStartLine()), $reason, $resolution, $originalName);
    }

    private function declarationName(Node $node): string
    {
        $name = match (true) {
            $node instanceof Stmt\ClassLike => $node->namespacedName,
            $node instanceof Stmt\Function_ => $node->namespacedName,
            default => null,
        };

        return $name instanceof Name ? $name->toString() : ($node->name?->toString() ?? '{anonymous}');
    }

    private function currentClass(): ?string
    {
        return $this->classStack === [] ? null : $this->classStack[array_key_last($this->classStack)];
    }

    private function currentCallable(): ?string
    {
        return $this->callableStack === [] ? $this->currentClass() : $this->callableStack[array_key_last($this->callableStack)];
    }
}
