<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Validated provider interpretation before it is attached to a report. */
final readonly class AiResponse
{
    /**
     * @param list<AiObservation> $observations
     * @param list<AiUnknown> $unknowns
     */
    public function __construct(public array $observations, public array $unknowns)
    {
    }
}
