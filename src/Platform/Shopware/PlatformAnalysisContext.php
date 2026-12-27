<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\EvidenceFactory;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Source\IndexedFile;

/** Shared bounded evidence collector for one Shopware analysis pass. */
final class PlatformAnalysisContext
{
    private const int MAX_INTERMEDIATE_RECORDS = 10000;

    private readonly EvidenceFactory $evidenceFactory;
    /** @var list<Fact> */
    private array $facts = [];

    /** @var list<Evidence> */
    private array $evidence = [];

    /** @var list<UnresolvedReference> */
    private array $unresolved = [];

    private bool $limitExceeded = false;

    private int $intermediateRecords = 0;

    private bool $intermediateLimitReported = false;

    public function __construct(private readonly int $remainingFacts, private readonly int $remainingUnresolved)
    {
        $this->evidenceFactory = new EvidenceFactory();
    }

    /** @param array<string, mixed> $details */
    public function addFact(string $kind, string $name, IndexedFile $file, int $line, ?int $endLine = null, array $details = []): ?Fact
    {
        if (count($this->facts) >= $this->remainingFacts) {
            $this->limitExceeded = true;

            return null;
        }

        [$fact, $evidence] = $this->evidenceFactory->create($file, $kind, $name, max(1, $line), max(max(1, $line), $endLine ?? $line), $details);
        $this->facts[] = $fact;
        $this->evidence[] = $evidence;

        return $fact;
    }

    public function addUnresolved(string $kind, IndexedFile $file, int $line, string $reason): void
    {
        if ($file->lineCount < 1) {
            return;
        }
        if (count($this->unresolved) >= $this->remainingUnresolved) {
            $this->limitExceeded = true;

            return;
        }

        $this->unresolved[] = new UnresolvedReference($kind, $file->path, min(max(1, $line), $file->lineCount), $reason);
    }

    /**
     * Bounds normalized declarations and nested records before they create report facts.
     * The shared counter applies across service formats and integration analyzers in one pass.
     */
    public function reserveIntermediate(IndexedFile $file, int $line): bool
    {
        if ($this->intermediateRecords >= self::MAX_INTERMEDIATE_RECORDS) {
            $this->limitExceeded = true;
            if (!$this->intermediateLimitReported) {
                $this->intermediateLimitReported = true;
                $this->addUnresolved('PLATFORM_INTERMEDIATE_LIMIT', $file, $line, 'The shared platform intermediate-record limit was reached.');
            }
            return false;
        }
        ++$this->intermediateRecords;
        return true;
    }

    /** @return list<Fact> */
    public function facts(): array
    {
        return $this->facts;
    }

    /** @return list<Evidence> */
    public function evidence(): array
    {
        return $this->evidence;
    }

    /** @return list<UnresolvedReference> */
    public function unresolved(): array
    {
        return $this->unresolved;
    }

    public function limitExceeded(): bool
    {
        return $this->limitExceeded;
    }
}
