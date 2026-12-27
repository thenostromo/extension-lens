<?php

declare(strict_types=1);

namespace ExtensionLens\Qa;

/** The bounded deterministic QA result and its generation-only coverage. */
final readonly class QaGenerationResult
{
    /**
     * @param list<QaScenario> $scenarios
     * @param list<string> $limitations
     */
    public function __construct(
        public string $status,
        public array $scenarios,
        public int $candidateCount,
        public int $omittedCount,
        public array $limitations,
        public string $resultKind = 'SCENARIOS_GENERATED',
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'coverage' => [
                'status' => $this->status,
                'candidate_count' => $this->candidateCount,
                'scenario_count' => count($this->scenarios),
                'omitted_count' => $this->omittedCount,
                'result_kind' => $this->resultKind,
                'limitations' => $this->limitations,
            ],
            'scenarios' => array_map(static fn (QaScenario $scenario): array => $scenario->toArray(), $this->scenarios),
        ];
    }
}
