<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use ExtensionLens\Application\ApplicationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class AnalyzeCommandTest extends TestCase
{
    public function testAnalyzeCommandPrintsNotAnalyzedReport(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticPromotion']);

        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
        self::assertSame('fixtures/shopware/SyntheticPromotion', $report['target']);
    }
}
