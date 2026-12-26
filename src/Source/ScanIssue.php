<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

final readonly class ScanIssue
{
    public function __construct(
        public ScanIssueKind $kind,
        public string $path,
        public string $message,
    ) {
    }

    /** @return array{kind: string, path: string, message: string} */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'path' => $this->path,
            'message' => $this->message,
        ];
    }
}
