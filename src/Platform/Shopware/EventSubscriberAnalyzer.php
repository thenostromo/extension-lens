<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;

/** Reports subscriber declarations separately from Symfony DI registration evidence. */
final class EventSubscriberAnalyzer
{
    private const string SUBSCRIBER_INTERFACE = 'Symfony\\Component\\EventDispatcher\\EventSubscriberInterface';

    /** @param list<IndexedFile> $files
     *  @param list<array<string, mixed>> $services
     *  @return list<array<string, mixed>>
     */
    public function analyze(array $files, array $services, ShopwarePhpParser $parser, PlatformAnalysisContext $context): array
    {
        $subscribers = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Php || ($nodes = $parser->parse($file)) === null) {
                continue;
            }
            foreach ($parser->descendants($nodes) as $node) {
                if (!$node instanceof Stmt\Class_ || $node->name === null || !$this->implementsSubscriber($node)) {
                    continue;
                }
                $className = ($node->namespacedName ?? $node->name)->toString();
                $method = null;
                foreach ($node->stmts as $member) {
                    if ($member instanceof Stmt\ClassMethod && strtolower($member->name->toString()) === 'getsubscribedevents') {
                        $method = $member;
                    }
                }
                $implementationFact = $context->addFact('EVENT_SUBSCRIBER_IMPLEMENTATION', $className, $file, max(1, $node->getStartLine()), max(1, $node->getEndLine()), ['interface' => self::SUBSCRIBER_INTERFACE]);
                if ($implementationFact === null) {
                    continue;
                }
                if ($method === null) {
                    $context->addUnresolved('MISSING_SUBSCRIBED_EVENTS_METHOD', $file, max(1, $node->getStartLine()), 'Subscriber class has no statically declared getSubscribedEvents() method.');
                }
                $subscriptions = $method === null ? [] : $this->subscriptions($method, $node, $file, $className, $parser, $context);
                $serviceDeclarations = [];
                $registrations = [];
                foreach ($services as $service) {
                    if (!is_string($service['class'] ?? null) || strcasecmp(ltrim($service['class'], '\\'), ltrim($className, '\\')) !== 0) {
                        continue;
                    }
                    $serviceDeclarations[] = ['service_id' => $service['id'], 'path' => $service['path'], 'line' => $service['line'], 'fact_id' => $service['fact_id']];
                    foreach ($service['registration_declarations'] as $declaration) {
                        $registrations[] = ['kind' => $declaration['kind'], 'service_id' => $service['id'], 'path' => $declaration['path'], 'line' => $declaration['line'], 'fact_id' => $declaration['fact_id']];
                    }
                }
                $subscribers[] = [
                    'class' => $className,
                    'interface' => self::SUBSCRIBER_INTERFACE,
                    'subscriptions' => $subscriptions,
                    'registered' => $registrations !== [],
                    'registration_status' => $registrations !== [] ? 'STATIC_REGISTRATION_EVIDENCE' : ($serviceDeclarations !== [] ? 'SERVICE_DECLARED_NO_REGISTRATION_EVIDENCE' : 'NO_DI_SERVICE_EVIDENCE'),
                    'service_declarations' => $serviceDeclarations,
                    'registration_declarations' => $registrations,
                    'path' => $file->path,
                    'line' => max(1, $node->getStartLine()),
                    'fact_id' => $implementationFact->id,
                ];
            }
        }
        usort($subscribers, static fn (array $a, array $b): int => [$a['path'], $a['class']] <=> [$b['path'], $b['class']]);

        return $subscribers;
    }

    private function implementsSubscriber(Stmt\Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            $resolved = $interface->getAttribute('resolvedName');
            $name = $resolved instanceof Name ? $resolved->toString() : $interface->toString();
            if (strcasecmp(ltrim($name, '\\'), self::SUBSCRIBER_INTERFACE) === 0) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{event: string, handler: ?string, priority: ?int, path: string, line: int, fact_id: string}> */
    private function subscriptions(Stmt\ClassMethod $method, Stmt\Class_ $class, IndexedFile $file, string $ownerClass, ShopwarePhpParser $parser, PlatformAnalysisContext $context): array
    {
        $body = array_values($method->stmts ?? []);
        $conditional = false;
        $returns = [];
        foreach ($parser->descendants($body) as $node) {
            if ($node instanceof Stmt\If_ || $node instanceof Stmt\Switch_ || $node instanceof Expr\Match_ || $node instanceof Stmt\For_ || $node instanceof Stmt\Foreach_ || $node instanceof Stmt\While_ || $node instanceof Stmt\Do_) {
                $conditional = true;
            }
            if ($node instanceof Stmt\Return_) {
                $returns[] = $node;
            }
        }
        if ($conditional || count($returns) !== 1 || !$returns[0]->expr instanceof Expr\Array_) {
            $context->addUnresolved($conditional ? 'CONDITIONAL_SUBSCRIBED_EVENTS' : 'DYNAMIC_SUBSCRIBED_EVENTS', $file, max(1, $method->getStartLine()), 'Subscription declarations are conditional, multiple-return, or not one literal array; no effective map is inferred.');

            return [];
        }

        $constants = $this->literalClassConstants($class);
        $result = [];
        foreach ($returns[0]->expr->items as $item) {
            if ($item->key === null) {
                $context->addUnresolved('DYNAMIC_SUBSCRIBED_EVENT', $file, max(1, $returns[0]->getStartLine()), 'Subscription map has an entry without a statically resolvable key.');
                continue;
            }
            $event = $this->eventName($item->key, $constants, $ownerClass);
            if ($event === null || trim($event) === '') {
                $context->addUnresolved('DYNAMIC_SUBSCRIBED_EVENT', $file, max(1, $item->getStartLine()), 'Event key is dynamic or uses an unresolved external constant.');
                continue;
            }
            foreach ($this->handlerSpecs($item->value) as [$handler, $priority, $resolved]) {
                if (!$resolved) {
                    $context->addUnresolved('DYNAMIC_SUBSCRIBED_HANDLER', $file, max(1, $item->getStartLine()), 'Handler declaration or priority is not a supported literal.');
                    continue;
                }
                $fact = $context->addFact('EVENT_SUBSCRIPTION_DECLARATION', $event, $file, max(1, $item->getStartLine()), max(1, $item->getEndLine()), ['handler' => $handler, 'priority' => $priority]);
                if ($fact !== null) {
                    $result[] = ['event' => $event, 'handler' => $handler, 'priority' => $priority, 'path' => $file->path, 'line' => max(1, $item->getStartLine()), 'fact_id' => $fact->id];
                }
            }
        }

        return $result;
    }

    /** @return array<string, string> */
    private function literalClassConstants(Stmt\Class_ $class): array
    {
        $constants = [];
        foreach ($class->stmts as $node) {
            if (!$node instanceof Stmt\ClassConst) {
                continue;
            }
            foreach ($node->consts as $constant) {
                if ($constant->value instanceof Node\Scalar\String_) {
                    $constants[$constant->name->toString()] = $constant->value->value;
                }
            }
        }
        return $constants;
    }

    /** @return list<array{?string, ?int, bool}> */
    private function handlerSpecs(Expr $value): array
    {
        if ($value instanceof Node\Scalar\String_) {
            return [[trim($value->value) !== '' ? $value->value : null, null, trim($value->value) !== '']];
        }
        if (!$value instanceof Expr\Array_) {
            return [[null, null, false]];
        }
        $single = $this->singleHandlerSpec($value);
        if ($single !== null) {
            return [$single];
        }
        $result = [];
        foreach ($value->items as $item) {
            if ($item->key !== null || !$item->value instanceof Expr\Array_ || ($spec = $this->singleHandlerSpec($item->value)) === null || !$spec[2]) {
                return [[null, null, false]];
            }
            $result[] = $spec;
        }

        return $result === [] ? [[null, null, false]] : $result;
    }

    /** @return array{?string, ?int, bool}|null */
    private function singleHandlerSpec(Expr\Array_ $value): ?array
    {
        $items = $value->items;
        if ($items === []) {
            return null;
        }
        $named = false;
        foreach ($items as $item) {
            $named = $named || ($item->key instanceof Node\Scalar\String_);
        }
        if ($named) {
            $values = [];
            foreach ($items as $item) {
                if (!$item->key instanceof Node\Scalar\String_ || isset($values[$item->key->value])) {
                    return null;
                }
                $values[$item->key->value] = $item->value;
            }
            if (!isset($values['method']) || array_diff(array_keys($values), ['method', 'priority', 'before', 'after']) !== []) {
                return null;
            }
            $method = $values['method'];
            $priorityNode = $values['priority'] ?? null;
            foreach (['before', 'after'] as $constraint) {
                if (isset($values[$constraint]) && !$this->literalConstraint($values[$constraint])) {
                    return [null, null, false];
                }
            }
        } else {
            if (count($items) > 2 || $items[0]->key !== null || (isset($items[1]) && $items[1]->key !== null)) {
                return null;
            }
            $method = $items[0]->value;
            if (!$method instanceof Node\Scalar\String_) {
                return null;
            }
            $priorityNode = $items[1]->value ?? null;
        }
        $handler = $method instanceof Node\Scalar\String_ && trim($method->value) !== '' ? $method->value : null;
        $priority = $priorityNode === null ? null : $this->literalInteger($priorityNode);

        return [$handler, $priority, $handler !== null && ($priorityNode === null || $priority !== null)];
    }

    private function literalConstraint(Expr $expression): bool
    {
        if ($expression instanceof Node\Scalar\String_) {
            return trim($expression->value) !== '';
        }
        if (!$expression instanceof Expr\Array_) {
            return false;
        }
        foreach ($expression->items as $item) {
            if (!$item->value instanceof Node\Scalar\String_ || trim($item->value->value) === '') {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, string> $constants */
    private function eventName(Expr $expression, array $constants, string $ownerClass): ?string
    {
        if ($expression instanceof Node\Scalar\String_) {
            return $expression->value;
        }
        if (!$expression instanceof Expr\ClassConstFetch || !$expression->class instanceof Name || !$expression->name instanceof Node\Identifier) {
            return null;
        }
        if (strtolower($expression->name->toString()) === 'class') {
            $className = strtolower($expression->class->toString());
            if (in_array($className, ['static', 'parent'], true)) {
                return null;
            }
            if ($className === 'self') {
                return $ownerClass;
            }
            $resolved = $expression->class->getAttribute('resolvedName');
            return $resolved instanceof Name ? $resolved->toString() : $expression->class->toString();
        }
        $className = strtolower($expression->class->toString());
        $resolved = $expression->class->getAttribute('resolvedName');
        $isOwner = $className === 'self'
            || ($resolved instanceof Name && strcasecmp(ltrim($resolved->toString(), '\\'), ltrim($ownerClass, '\\')) === 0);

        return $isOwner ? ($constants[$expression->name->toString()] ?? null) : null;
    }

    private function literalInteger(?Expr $expression): ?int
    {
        if ($expression instanceof Node\Scalar\Int_) {
            return $expression->value;
        }
        if ($expression instanceof Expr\UnaryMinus && $expression->expr instanceof Node\Scalar\Int_) {
            return -$expression->expr->value;
        }
        if ($expression instanceof Expr\UnaryPlus && $expression->expr instanceof Node\Scalar\Int_) {
            return $expression->expr->value;
        }

        return null;
    }
}
