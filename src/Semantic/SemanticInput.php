<?php

declare(strict_types=1);

namespace ExtensionLens\Semantic;

/** Platform-neutral candidates assembled from validated upstream analysis records. */
final readonly class SemanticInput
{
    /**
     * @param list<array{id: string, category: string, title: string, description: string, related_components: list<string>, supporting_fact_ids: list<string>, limitations: list<string>}> $capabilities
     * @param list<array{id: string, kind: string, from: string, to: string, description: string, supporting_fact_ids: list<string>, limitations: list<string>}> $relationships
     * @param list<string> $limitations
     * @param list<string> $directFactIds
     */
    public function __construct(
        public string $upstreamStatus,
        public array $capabilities,
        public array $relationships,
        public array $limitations,
        public bool $limitReached,
        public array $directFactIds,
    ) {
    }
}
