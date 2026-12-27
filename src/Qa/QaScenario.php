<?php

declare(strict_types=1);

namespace ExtensionLens\Qa;

/** A deterministic manual-review recommendation linked to validated upstream records. */
final readonly class QaScenario
{
    /**
     * @param list<string> $factIds
     * @param list<array{evidence_id: string, path: string, start_line: int, end_line: int}> $evidence
     * @param list<array{locator: string, kind: string, path: string, line: int}> $unresolvedReferences
     * @param list<string> $prerequisites
     * @param list<string> $steps
     * @param list<string> $limitations
     */
    public function __construct(
        public string $id,
        public string $category,
        public string $title,
        public string $reason,
        public array $prerequisites,
        public array $steps,
        public string $verificationQuestion,
        public array $limitations,
        public array $factIds,
        public array $evidence,
        public array $unresolvedReferences = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'title' => $this->title,
            'reason' => $this->reason,
            'prerequisites' => $this->prerequisites,
            'steps' => $this->steps,
            'verification_question' => $this->verificationQuestion,
            'limitations' => $this->limitations,
            'fact_ids' => $this->factIds,
            'evidence' => $this->evidence,
            'unresolved_references' => $this->unresolvedReferences,
        ];
    }
}
