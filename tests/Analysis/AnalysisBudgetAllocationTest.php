<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Analysis;

use ExtensionLens\Analysis\AnalysisBudgetAllocation;
use ExtensionLens\Source\ScanLimits;
use PHPUnit\Framework\TestCase;

final class AnalysisBudgetAllocationTest extends TestCase
{
    public function testPlatformReservationUsesExistingGlobalCeilings(): void
    {
        $allocation = AnalysisBudgetAllocation::forLimits(new ScanLimits(maxFacts: 10_000, maxUnresolved: 10_000), true);

        self::assertSame(6_500, $allocation->sourceFacts);
        self::assertSame(3_500, $allocation->reservedPlatformFacts);
        self::assertSame(7_500, $allocation->sourceUnresolved);
        self::assertSame(2_500, $allocation->reservedPlatformUnresolved);
        self::assertSame(10_000, $allocation->sourceFacts + $allocation->reservedPlatformFacts);
        self::assertSame(10_000, $allocation->sourceUnresolved + $allocation->reservedPlatformUnresolved);
    }

    public function testNoReservationAndSmallOrZeroLimitsAreSafe(): void
    {
        $noPlatform = AnalysisBudgetAllocation::forLimits(new ScanLimits(maxFacts: 7, maxUnresolved: 3), false);
        self::assertSame([7, 0, 3, 0], [$noPlatform->sourceFacts, $noPlatform->reservedPlatformFacts, $noPlatform->sourceUnresolved, $noPlatform->reservedPlatformUnresolved]);

        $small = AnalysisBudgetAllocation::forLimits(new ScanLimits(maxFacts: 1, maxUnresolved: 1), true);
        self::assertSame([0, 1, 0, 1], [$small->sourceFacts, $small->reservedPlatformFacts, $small->sourceUnresolved, $small->reservedPlatformUnresolved]);

        $zero = AnalysisBudgetAllocation::forLimits(new ScanLimits(maxFacts: 0, maxUnresolved: 0), true);
        self::assertSame([0, 0, 0, 0], [$zero->sourceFacts, $zero->reservedPlatformFacts, $zero->sourceUnresolved, $zero->reservedPlatformUnresolved]);
    }
}
