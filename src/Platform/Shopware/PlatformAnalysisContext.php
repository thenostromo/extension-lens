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
    private const int RESERVED_METADATA_PERCENT = 40;
    private const int MAX_SERVICE_DECLARATION_PERCENT = 25;

    private readonly EvidenceFactory $evidenceFactory;
    /** @var list<Fact> */
    private array $facts = [];

    /** @var list<Evidence> */
    private array $evidence = [];

    /** @var list<UnresolvedReference> */
    private array $unresolved = [];

    private bool $limitExceeded = false;

    private int $intermediateRecords = 0;

    private int $metadataFacts = 0;

    private int $serviceFacts = 0;

    private int $metadataUnresolved = 0;

    private int $serviceUnresolved = 0;

    private readonly int $metadataFactLimit;

    private readonly int $serviceFactLimit;

    private readonly int $metadataUnresolvedLimit;

    private readonly int $serviceUnresolvedLimit;

    private bool $intermediateLimitReported = false;

    public function __construct(private readonly int $remainingFacts, private readonly int $remainingUnresolved)
    {
        $this->evidenceFactory = new EvidenceFactory();
        $this->metadataFactLimit = self::quota($remainingFacts, self::RESERVED_METADATA_PERCENT);
        $this->serviceFactLimit = self::quota($remainingFacts, self::MAX_SERVICE_DECLARATION_PERCENT);
        $this->metadataUnresolvedLimit = self::quota($remainingUnresolved, self::RESERVED_METADATA_PERCENT);
        $this->serviceUnresolvedLimit = self::quota($remainingUnresolved, self::MAX_SERVICE_DECLARATION_PERCENT);
    }

    /** @param array<string, mixed> $details */
    public function addFact(string $kind, string $name, IndexedFile $file, int $line, ?int $endLine = null, array $details = []): ?Fact
    {
        $category = self::factCategory($kind);
        $categoryLimitReached = match ($category) {
            'metadata' => $this->metadataFacts >= $this->metadataFactLimit,
            'service' => $this->serviceFacts >= $this->serviceFactLimit,
            default => false,
        };
        if (count($this->facts) >= $this->remainingFacts || $categoryLimitReached) {
            $this->limitExceeded = true;

            return null;
        }

        [$fact, $evidence] = $this->evidenceFactory->create($file, $kind, $name, max(1, $line), max(max(1, $line), $endLine ?? $line), $details);
        $this->facts[] = $fact;
        $this->evidence[] = $evidence;
        if ($category === 'metadata') {
            ++$this->metadataFacts;
        } elseif ($category === 'service') {
            ++$this->serviceFacts;
        }

        return $fact;
    }

    public function addUnresolved(string $kind, IndexedFile $file, int $line, string $reason): void
    {
        if ($file->lineCount < 1) {
            return;
        }
        $category = self::unresolvedCategory($kind);
        $categoryLimitReached = match ($category) {
            'metadata' => $this->metadataUnresolved >= $this->metadataUnresolvedLimit,
            'service' => $this->serviceUnresolved >= $this->serviceUnresolvedLimit,
            default => false,
        };
        if (count($this->unresolved) >= $this->remainingUnresolved || $categoryLimitReached) {
            $this->limitExceeded = true;

            return;
        }

        $this->unresolved[] = new UnresolvedReference($kind, $file->path, min(max(1, $line), $file->lineCount), $reason);
        if ($category === 'metadata') {
            ++$this->metadataUnresolved;
        } elseif ($category === 'service') {
            ++$this->serviceUnresolved;
        }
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

    private static function quota(int $available, int $percentage): int
    {
        return $available === 0 ? 0 : min($available, max(1, (int) floor($available * $percentage / 100)));
    }

    private static function factCategory(string $kind): string
    {
        if (str_starts_with($kind, 'SERVICE_')) {
            return 'service';
        }
        if (in_array($kind, ['COMPOSER_PACKAGE_NAME', 'DECLARED_VERSION', 'COMPOSER_PACKAGE_TYPE', 'COMPOSER_DEPENDENCY', 'PLUGIN_LABEL', 'SHOPWARE_PLUGIN_CLASS_DECLARATION', 'PLATFORM_INDICATOR'], true)) {
            return 'metadata';
        }

        return 'general';
    }

    private static function unresolvedCategory(string $kind): string
    {
        if (str_starts_with($kind, 'SERVICE_')
            || str_starts_with($kind, 'DYNAMIC_SERVICE_')
            || str_starts_with($kind, 'UNSUPPORTED_SERVICE_')
            || str_starts_with($kind, 'DYNAMIC_PHP_SERVICE_')
            || str_starts_with($kind, 'UNSUPPORTED_PHP_SERVICE_')
            || str_starts_with($kind, 'UNSUPPORTED_YAML_SERVICE_')
            || str_starts_with($kind, 'UNSUPPORTED_XML_SERVICE_')
            || str_starts_with($kind, 'MALFORMED_SERVICE_')) {
            return 'service';
        }
        if (str_starts_with($kind, 'COMPOSER_') || str_starts_with($kind, 'PLATFORM_')) {
            return 'metadata';
        }

        return 'general';
    }
}
