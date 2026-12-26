<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Source\SourceIndex;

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
