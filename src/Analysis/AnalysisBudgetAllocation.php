<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Source\ScanLimits;

/**
 * Splits existing output ceilings between source syntax and an optional specialized analysis stage.
 *
 * The global ceilings are unchanged. The reserved capacity remains available to the platform stage
 * through the original ScanLimits on SourceAnalysisResult.
 */
final readonly class AnalysisBudgetAllocation
{
    private const int PLATFORM_FACT_PERCENT = 35;
    private const int PLATFORM_UNRESOLVED_PERCENT = 25;

    public function __construct(
        public int $sourceFacts,
        public int $sourceUnresolved,
        public int $reservedPlatformFacts,
        public int $reservedPlatformUnresolved,
    ) {
    }

    public static function forLimits(ScanLimits $limits, bool $reservePlatformCapacity): self
    {
        if (!$reservePlatformCapacity) {
            return new self($limits->maxFacts, $limits->maxUnresolved, 0, 0);
        }

        $platformFacts = self::reservedCapacity($limits->maxFacts, self::PLATFORM_FACT_PERCENT);
        $platformUnresolved = self::reservedCapacity($limits->maxUnresolved, self::PLATFORM_UNRESOLVED_PERCENT);

        return new self(
            $limits->maxFacts - $platformFacts,
            $limits->maxUnresolved - $platformUnresolved,
            $platformFacts,
            $platformUnresolved,
        );
    }

    private static function reservedCapacity(int $globalLimit, int $percent): int
    {
        if ($globalLimit === 0) {
            return 0;
        }

        return min($globalLimit, max(1, (int) ceil($globalLimit * $percent / 100)));
    }
}
