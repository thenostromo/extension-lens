<?php

declare(strict_types=1);

namespace ExtensionLens\Evidence;

use ExtensionLens\Source\IndexedFile;

final class EvidenceFactory
{
    /** @var array<string, int> */
    private array $occurrences = [];

    /** @param array<string, mixed> $details
     *  @return array{Fact, Evidence}
     */
    public function create(
        IndexedFile $source,
        string $kind,
        string $name,
        int $startLine,
        int $endLine,
        array $details = [],
    ): array {
        $identity = implode("\0", [$source->path, $source->sha256, (string) $startLine, (string) $endLine, $kind, $name]);
        $occurrence = $this->occurrences[$identity] ?? 0;
        $this->occurrences[$identity] = $occurrence + 1;

        $evidenceId = 'ev-' . hash('sha256', $identity . "\0" . $occurrence);
        $factId = 'fact-' . hash('sha256', $evidenceId . "\0" . json_encode($details, JSON_THROW_ON_ERROR));
        $evidence = new Evidence($evidenceId, $source->path, $startLine, $endLine, $source->sha256);

        return [
            new Fact($factId, $kind, $name, 'DIRECT_CODE_FACT', $evidenceId, $details),
            $evidence,
        ];
    }
}
