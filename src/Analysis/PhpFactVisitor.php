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

    public function __construct(
        private readonly IndexedFile $source,
        private readonly EvidenceFactory $evidenceFactory,
    ) {
    }

    public function enterNode(Node $node): ?int
    {
        if ($node instanceof Stmt\Namespace_ && $node->name !== null) {
            $this->addFact('NAMESPACE', $node->name->toString(), $node->name);
        }

        if ($node instanceof Stmt\ClassLike) {
            $name = $this->resolvedNodeName($node) ?? $node->name?->toString() ?? '{anonymous}';
            $this->classStack[] = $name;
            $kind = match (true) {
                $node instanceof Stmt\Class_ => 'CLASS',
                $node instanceof Stmt\Interface_ => 'INTERFACE',
                $node instanceof Stmt\Trait_ => 'TRAIT',
                $node instanceof Stmt\Enum_ => 'ENUM',
                default => throw new \LogicException('Unsupported class-like node.'),
            };
            $this->addFact($kind, $name, $node);

            if ($node instanceof Stmt\Class_ && $node->extends !== null) {
                $this->addFact('INHERITANCE', $node->extends->toString(), $node->extends, ['owner' => $name, 'relation' => 'extends']);
            }
            if ($node instanceof Stmt\Interface_) {
                foreach ($node->extends as $parent) {
                    $this->addFact('INHERITANCE', $parent->toString(), $parent, ['owner' => $name, 'relation' => 'extends']);
                }
            }
            if ($node instanceof Stmt\Class_ || $node instanceof Stmt\Enum_) {
                foreach ($node->implements as $interface) {
                    $this->addFact('IMPLEMENTS', $interface->toString(), $interface, ['owner' => $name]);
                }
            }
        }

        if ($node instanceof Stmt\TraitUse) {
            foreach ($node->traits as $trait) {
                $this->addFact('TRAIT_USE', $trait->toString(), $trait, ['owner' => $this->currentClass()]);
            }
        }

        if ($node instanceof Stmt\ClassMethod) {
            $this->addFact('METHOD', $node->name->toString(), $node, ['owner' => $this->currentClass()]);
        } elseif ($node instanceof Stmt\Function_) {
            $this->addFact('FUNCTION', $this->resolvedNodeName($node) ?? $node->name->toString(), $node);
        }

        if ($node instanceof Node\Attribute) {
            $this->addFact('ATTRIBUTE', $node->name->toString(), $node, ['owner' => $this->currentClass()]);
        }

        if ($node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_ || $node instanceof Stmt\Else_ || $node instanceof Stmt\Switch_ || $node instanceof Stmt\Case_ || $node instanceof Expr\Match_ || $node instanceof Expr\Ternary) {
            $this->addFact('CONDITION', $node->getType(), $node);
        }

        $this->visitCall($node);

        return null;
    }

    public function leaveNode(Node $node): ?int
    {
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

    private function visitCall(Node $node): void
    {
        if ($node instanceof Expr\FuncCall) {
            if ($node->name instanceof Name) {
                $name = $node->name->getAttribute('resolvedName')?->toString() ?? $node->name->toString();
                $this->addFact('FUNCTION_CALL', $name, $node);
            } else {
                $this->addUnresolved('DYNAMIC_FUNCTION_CALL', $node, 'The function name is not statically determined.');
            }

            return;
        }

        if ($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall) {
            if ($node->name instanceof Identifier) {
                $kind = $node instanceof Expr\NullsafeMethodCall ? 'NULLSAFE_METHOD_CALL' : 'METHOD_CALL';
                $this->addFact($kind, $node->name->toString(), $node);
            } else {
                $this->addUnresolved('DYNAMIC_METHOD_CALL', $node, 'The method name is not statically determined.');
            }

            return;
        }

        if ($node instanceof Expr\StaticCall) {
            if ($node->name instanceof Identifier) {
                $this->addFact('STATIC_METHOD_CALL', $node->name->toString(), $node);
            } else {
                $this->addUnresolved('DYNAMIC_STATIC_METHOD_CALL', $node, 'The static method name is not statically determined.');
            }
        }
    }

    /** @param array<string, string|null> $details */
    private function addFact(string $kind, string $name, Node $node, array $details = []): void
    {
        $startLine = max(1, $node->getStartLine());
        $endLine = max($startLine, $node->getEndLine());
        [$fact, $evidence] = $this->evidenceFactory->create($this->source, $kind, $name, $startLine, $endLine, $details);
        $this->facts[] = $fact;
        $this->evidence[] = $evidence;
    }

    private function addUnresolved(string $kind, Node $node, string $reason): void
    {
        $this->unresolved[] = new UnresolvedReference($kind, $this->source->path, max(1, $node->getStartLine()), $reason);
    }

    private function currentClass(): ?string
    {
        return $this->classStack === [] ? null : $this->classStack[array_key_last($this->classStack)];
    }

    private function resolvedNodeName(Node $node): ?string
    {
        $name = $node->getAttribute('namespacedName');

        return $name instanceof Name ? $name->toString() : null;
    }
}
