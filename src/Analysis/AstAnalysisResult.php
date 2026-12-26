<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Source\SourceIndex;

/**
 * Immutable result of PHP syntax extraction over a source index.
 *
 * Each fact has one evidence record. Unresolved references retain source locations but make no
 * claim that a dynamic or ambiguous name was successfully resolved.
 */
final readonly class AstAnalysisResult
{
    /** @param list<Fact> $facts
     *  @param list<Evidence> $evidence
     *  @param list<UnresolvedReference> $unresolved
     */
    public function __construct(
        public SourceIndex $sourceIndex,
        public array $facts,
        public array $evidence,
        public array $unresolved,
    ) {
    }
}
