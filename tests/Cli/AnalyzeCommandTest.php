<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use ExtensionLens\Application\ApplicationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class AnalyzeCommandTest extends TestCase
{
    public function testAnalyzeCommandPrintsJsonAndReturnsAnalysisNotPerformedExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticPromotion']);

        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(3, $exitCode);
        self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
        self::assertSame('fixtures/shopware/SyntheticPromotion', $report['target']);
        self::assertSame([], $report['evidence']);
    }

    public function testEmptyTargetReturnsInvalidInputExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());

        self::assertSame(2, $tester->run(['command' => 'analyze', 'target' => " \t"]));
    }

    public function testTargetIsPreservedAsRawJsonWithAnsiEnabled(): void
    {
        $target = "extension/<error>risk & café</error>/\u{001B}[31mred\u{001B}[0m";
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run([
            'command' => 'analyze',
            'target' => $target,
            '--ansi' => true,
        ]);

        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(3, $exitCode);
        self::assertSame($target, $report['target']);
    }
}
