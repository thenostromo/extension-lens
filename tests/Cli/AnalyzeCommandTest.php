<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use ExtensionLens\Application\ApplicationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class AnalyzeCommandTest extends TestCase
{
    public function testHelpDescribesImplementedLocalSourceAnalysis(): void
    {
        $description = (new ApplicationFactory())->create()->find('analyze')->getDescription();

        self::assertStringContainsString('Index a local extension directory', $description);
        self::assertStringNotContainsString('not yet available', $description);
    }

    public function testAnalyzeCommandPrintsSourceReportForExistingDirectory(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticPromotion']);

        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(0, $exitCode);
        self::assertSame('2.0.0', $report['schema_version']);
        self::assertSame('SOURCE_INDEX', $report['analysis']['stage']);
        self::assertSame('COMPLETE', $report['analysis']['status']);
        self::assertSame('fixtures/shopware/SyntheticPromotion', $report['target']);
        self::assertNotEmpty($report['source_index']['files']);
        self::assertNotEmpty($report['facts']);
    }

    public function testEmptyTargetReturnsInvalidInputExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());

        self::assertSame(2, $tester->run(['command' => 'analyze', 'target' => " \t"]));
    }

    public function testTargetIsPreservedAsRawJsonWithAnsiEnabled(): void
    {
        $parent = sys_get_temp_dir() . '/extension-<error>risk & café<';
        $target = $parent . '/error>-\u{001B}[31m-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($parent));
        self::assertTrue(mkdir($target));
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        try {
            $exitCode = $tester->run([
                'command' => 'analyze',
                'target' => $target,
                '--ansi' => true,
            ]);

            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(3, $exitCode);
            self::assertSame($target, $report['target']);
        } finally {
            rmdir($target);
            rmdir($parent);
        }
    }
}
