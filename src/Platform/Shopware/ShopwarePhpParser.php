<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;
use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Throwable;

/** Parses one indexed snapshot at a time; it does not retain ASTs across files. */
final class ShopwarePhpParser
{
    /** @return list<Stmt>|null Null means parse or name resolution did not complete. */
    public function parse(IndexedFile $file): ?array
    {
        try {
            $statements = (new ParserFactory())->createForNewestSupportedVersion()->parse($file->sourceBytes());
            if ($statements === null) {
                return null;
            }

            $resolved = array_values((new NodeTraverser(new NameResolver(null, ['replaceNodes' => false])))->traverse($statements));
            foreach ($resolved as $node) {
                if (!$node instanceof Stmt) {
                    return null;
                }
            }

            return $resolved;
        } catch (Throwable) {
            return null;
        }
    }

    /** @param list<Stmt> $statements
     *  @return iterable<Node>
     */
    public function descendants(array $statements): iterable
    {
        $stack = $statements;
        while ($stack !== []) {
            $node = array_pop($stack);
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
