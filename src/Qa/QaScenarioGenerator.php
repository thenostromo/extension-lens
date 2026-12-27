<?php

declare(strict_types=1);

namespace ExtensionLens\Qa;

/** Platform-neutral generator façade; concrete declaration rules are injected by adapters. */
final readonly class QaScenarioGenerator
{
    public function __construct(private QaScenarioRuleInterface $rules)
    {
    }

    /** @param array<string, mixed> $validatedReport */
    public function generate(array $validatedReport): QaGenerationResult
    {
        return $this->rules->generate($validatedReport);
    }
}
