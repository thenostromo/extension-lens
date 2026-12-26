<?php

declare(strict_types=1);

namespace ExtensionLens\Evidence;

/**
 * A source-location citation for one extracted fact.
 *
 * Paths are repository-relative UTF-8 paths, line ranges are one-based and inclusive, and the
 * digest identifies the exact indexed byte snapshot rather than a later filesystem state.
 */
final readonly class Evidence
{
    public function __construct(
        public string $id,
        public string $path,
        public int $startLine,
        public int $endLine,
        public string $sha256,
    ) {
    }

    /** @return array{id: string, path: string, start_line: int, end_line: int, sha256: string} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'path' => $this->path,
            'start_line' => $this->startLine,
            'end_line' => $this->endLine,
            'sha256' => $this->sha256,
        ];
    }
}
