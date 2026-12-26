<?php

declare(strict_types=1);

namespace ExtensionLens\Evidence;

final readonly class UnresolvedReference
{
    public function __construct(
        public string $kind,
        public string $path,
        public int $line,
        public string $reason,
    ) {
    }

    /** @return array{kind: string, path: string, line: int, reason: string} */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind,
            'path' => $this->path,
            'line' => $this->line,
            'reason' => $this->reason,
        ];
    }
}
