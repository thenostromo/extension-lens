<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** One AI-derived interpretation; its identifier is assigned locally from normalized content. */
final readonly class AiObservation
{
    /**
     * @param list<string> $factIds
     * @param list<string> $evidenceIds
     * @param list<string> $limitations
     */
    public function __construct(
        public string $id,
        public string $category,
        public string $title,
        public string $description,
        public array $factIds,
        public array $evidenceIds,
        public array $limitations,
    ) {
    }

    /** @return array{id: string, category: string, title: string, description: string, supporting_fact_ids: list<string>, source_evidence_ids: list<string>, limitations: list<string>} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'category' => $this->category, 'title' => $this->title, 'description' => $this->description, 'supporting_fact_ids' => $this->factIds, 'source_evidence_ids' => $this->evidenceIds, 'limitations' => $this->limitations];
    }
}
