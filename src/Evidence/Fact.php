<?php

declare(strict_types=1);

namespace ExtensionLens\Evidence;

/** A bounded, directly observable source fact linked to exactly one evidence identifier. */
final readonly class Fact
{
    /** @param array<string, mixed> $details */
    public function __construct(
        public string $id,
        public string $kind,
        public string $name,
        public string $classification,
        public string $evidenceId,
        public array $details = [],
    ) {
    }

    /** @return array{id: string, kind: string, name: string, classification: string, evidence_id: string, details: object} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'name' => $this->name,
            'classification' => $this->classification,
            'evidence_id' => $this->evidenceId,
            'details' => (object) $this->details,
        ];
    }
}
