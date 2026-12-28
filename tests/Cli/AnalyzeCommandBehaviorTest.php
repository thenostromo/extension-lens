<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use ExtensionLens\Application\ApplicationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class AnalyzeCommandBehaviorTest extends TestCase
{
    public function testHelpDescribesImplementedLocalSourceAnalysis(): void
    {
        $description = (new ApplicationFactory())->create()->find('analyze')->getDescription();

        self::assertStringContainsString('statically supported platform declarations', $description);
        self::assertStringNotContainsString('not yet available', $description);
    }

    public function testAnalyzeCommandPrintsSourceReportForExistingDirectory(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticPromotion']);

        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(0, $exitCode);
        self::assertSame('4.0.0', $report['schema_version']);
        self::assertSame('SHOPWARE_INTEGRATION_ANALYSIS', $report['analysis']['stage']);
        self::assertSame('PARTIAL', $report['analysis']['status']);
        self::assertSame('fixtures/shopware/SyntheticPromotion', $report['target']);
        self::assertNotEmpty($report['source_index']['files']);
        self::assertNotEmpty($report['facts']);
    }

    public function testStaticSemanticModeIsOptInAndProducesV5WithoutChangingDefault(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration']));
        self::assertSame('4.0.0', json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR)['schema_version']);

        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static']));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('5.0.1', $report['schema_version']);
        self::assertSame('SEMANTIC_ANALYSIS', $report['analysis']['stage']);
        self::assertNotEmpty($report['semantic']['capabilities']);
        self::assertNotEmpty($report['semantic']['relationships']);
        self::assertNotEmpty($report['facts']);
        foreach ([...$report['semantic']['capabilities'], ...$report['semantic']['relationships']] as $record) {
            foreach ($record['supporting_fact_ids'] as $factId) {
                self::assertContains($factId, array_column($report['facts'], 'id'));
            }
        }
    }

    public function testStaticSemanticModeWithSourceOnlySelectionMakesNoPlatformClaims(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--platform' => 'none', '--semantic' => 'static']));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('5.0.1', $report['schema_version']);
        self::assertSame('NOT_ANALYZED', $report['semantic']['coverage']['status']);
        self::assertSame([], $report['semantic']['capabilities']);
        self::assertSame([], $report['semantic']['relationships']);
    }

    public function testNotAnalyzedSemanticReportHasNoClaimsAndKeepsAnalysisExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $target = sys_get_temp_dir() . '/extension-lens-empty-' . bin2hex(random_bytes(5));
        self::assertTrue(mkdir($target));
        try {
            $exitCode = $tester->run(['command' => 'analyze', 'target' => $target, '--semantic' => 'static']);
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(3, $exitCode);
            self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
            self::assertSame([], $report['semantic']['capabilities']);
            self::assertSame([], $report['semantic']['relationships']);
            self::assertSame('NOT_ANALYZED', $report['semantic']['coverage']['status']);
        } finally {
            rmdir($target);
        }
    }

    public function testEmptyTargetReturnsInvalidInputExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());

        self::assertSame(2, $tester->run(['command' => 'analyze', 'target' => " \t"]));
    }

    public function testPlatformCanBeDisabledAndUnknownPlatformIsInvalidInput(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run([
            'command' => 'analyze',
            'target' => 'fixtures/shopware/SyntheticPromotion',
            '--platform' => 'none',
        ]);
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(0, $exitCode);
        self::assertSame('none', $report['platform']['selection']);
        self::assertSame('SOURCE_INDEX', $report['analysis']['stage']);
        self::assertSame([], $report['platform']['services']);
        self::assertSame([], $report['platform']['routes']);
        self::assertSame([], $report['platform']['scheduled_tasks']);
        self::assertSame([], $report['platform']['services']);

        $invalid = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(2, $invalid->run([
            'command' => 'analyze',
            'target' => 'fixtures/shopware/SyntheticPromotion',
            '--platform' => 'unknown',
        ]));
        self::assertStringContainsString('platform must be one of', $invalid->getDisplay());
    }

    public function testTargetIsPreservedAsRawJsonWithAnsiEnabled(): void
    {
        $parent = sys_get_temp_dir() . '/extension-<error>risk & café<';
        $target = $parent . '/error>-' . "\u{001B}[31m" . '-' . bin2hex(random_bytes(6));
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
