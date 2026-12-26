<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

final readonly class IndexedFile
{
    public function __construct(
        public string $path,
        public SourceFileType $type,
        public int $size,
        public string $sha256,
        public int $lineCount,
        public FileProcessingState $state,
        private string $sourceBytes,
    ) {
    }

    public function sourceBytes(): string
    {
        return $this->sourceBytes;
    }

    public function withState(FileProcessingState $state): self
    {
        return new self($this->path, $this->type, $this->size, $this->sha256, $this->lineCount, $state, $this->sourceBytes);
    }

    /** @return array{path: string, type: string, size: int, sha256: string, line_count: int, state: string} */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'type' => $this->type->value,
            'size' => $this->size,
            'sha256' => $this->sha256,
            'line_count' => $this->lineCount,
            'state' => $this->state->value,
        ];
    }
}
