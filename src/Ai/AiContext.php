<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Sanitized, bounded request context and its local selection audit data. */
final readonly class AiContext
{
    /**
     * @param list<array{path: string, start_line: int, end_line: int, evidence_id: string, bytes: int}> $selectedFiles
     * @param list<string> $factIds
     * @param list<string> $evidenceIds
     * @param list<string> $limitations
     */
    public function __construct(
        public AiContextMode $mode,
        public string $json,
        public array $selectedFiles,
        public array $factIds,
        public array $evidenceIds,
        public array $limitations,
    ) {
    }

    public function byteSize(): int
    {
        return strlen($this->json);
    }

    /** @return array{mode: string, context_bytes: int, selected_files: list<array{path: string, start_line: int, end_line: int, evidence_id: string, bytes: int}>, fact_count: int, evidence_count: int, limitations: list<string>} */
    public function preview(): array
    {
        return [
            'mode' => $this->mode->value,
            'context_bytes' => $this->byteSize(),
            'selected_files' => $this->selectedFiles,
            'fact_count' => count($this->factIds),
            'evidence_count' => count($this->evidenceIds),
            'limitations' => $this->limitations,
        ];
    }
}
