<?php

declare(strict_types=1);

namespace ExtensionLens\Qa;

/** Platform rule boundary for mapping validated declarations into QA candidates. */
interface QaScenarioRuleInterface
{
    /** @param array<string, mixed> $report */
    public function generate(array $report): QaGenerationResult;
}
