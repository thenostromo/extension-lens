<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** An explicit question or behavior the supplied context cannot establish. */
final readonly class AiUnknown
{
    /**
     * @param list<string> $factIds
     * @param list<string> $evidenceIds
     */
    public function __construct(public string $id, public string $question, public string $reason, public array $factIds, public array $evidenceIds)
    {
    }

    /** @return array{id: string, question: string, reason: string, supporting_fact_ids: list<string>, source_evidence_ids: list<string>} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'question' => $this->question, 'reason' => $this->reason, 'supporting_fact_ids' => $this->factIds, 'source_evidence_ids' => $this->evidenceIds];
    }
}
