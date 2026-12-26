<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

final readonly class SourceIndex
{
    /** @param list<IndexedFile> $files
     *  @param list<ScanIssue> $issues
     */
    public function __construct(
        public string $canonicalRoot,
        public array $files,
        public array $issues,
        public int $visitedEntries,
        public int $totalBytes,
    ) {
    }

    /** @return array{files: list<array{path: string, type: string, size: int, sha256: string, line_count: int, state: string}>, issues: list<array{kind: string, path: string, message: string}>} */
    public function toArray(): array
    {
        return [
            'files' => array_map(static fn (IndexedFile $file): array => $file->toArray(), $this->files),
            'issues' => array_map(static fn (ScanIssue $issue): array => $issue->toArray(), $this->issues),
        ];
    }
}
