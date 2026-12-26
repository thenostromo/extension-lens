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
        public string $resolution = 'DYNAMIC',
        public ?string $originalName = null,
        public ?string $resolvedName = null,
    ) {
    }

    /** @return array{kind: string, path: string, line: int, reason: string, resolution: string, original_name: ?string, resolved_name: ?string} */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind,
            'path' => $this->path,
            'line' => $this->line,
            'reason' => $this->reason,
            'resolution' => $this->resolution,
            'original_name' => $this->originalName,
            'resolved_name' => $this->resolvedName,
        ];
    }
}
