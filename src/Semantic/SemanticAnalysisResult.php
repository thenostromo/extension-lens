<?php

declare(strict_types=1);

namespace ExtensionLens\Semantic;

/** Deterministic, derived observations that remain separate from direct source facts. */
final readonly class SemanticAnalysisResult
{
    /**
     * @param list<array{id: string, category: string, title: string, description: string, related_components: list<string>, supporting_fact_ids: list<string>, limitations: list<string>}> $capabilities
     * @param list<array{id: string, kind: string, from: string, to: string, description: string, supporting_fact_ids: list<string>, limitations: list<string>}> $relationships
     * @param list<string> $limitations
     */
    public function __construct(
        public string $status,
        public array $capabilities,
        public array $relationships,
        public array $limitations,
        public bool $limitReached,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'coverage' => [
                'status' => $this->status,
                'capabilities' => count($this->capabilities),
                'relationships' => count($this->relationships),
                'limit_reached' => $this->limitReached,
                'limitations' => $this->limitations,
            ],
            'capabilities' => $this->capabilities,
            'relationships' => $this->relationships,
        ];
    }
}
