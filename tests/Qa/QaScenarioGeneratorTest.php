<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Qa;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareQaScenarioRules;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Qa\QaGenerationResult;
use ExtensionLens\Qa\QaScenario;
use ExtensionLens\Qa\QaScenarioGenerator;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\Presentation\MarkdownReportRenderer;
use ExtensionLens\Report\QaReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Source\SourceScanner;
use PHPUnit\Framework\TestCase;

final class QaScenarioGeneratorTest extends TestCase
{
    public function testSyntheticIntegrationFixtureProducesAllTenEvidenceBackedCategories(): void
    {
        $root = dirname(__DIR__, 2);
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root . '/fixtures/shopware/SyntheticIntegration');
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $v4 = (new AdvancedPlatformReport('fixture', $source, $platform))->toArray();
        $semanticInput = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
        $upstream = (new SemanticReport('fixture', $source, $platform, (new SemanticAnalyzer())->analyze($semanticInput)))->toArray();

        $result = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($upstream);
        $v7 = (new QaReport($upstream, $result))->toArray();
        $categories = array_values(array_unique(array_column($v7['qa']['scenarios'], 'category')));
        sort($categories);

        self::assertSame([
            'CONFIGURATION', 'CONSOLE_COMMAND', 'DAL_INTEGRATION', 'DATABASE_MIGRATION', 'EVENT_SUBSCRIBER',
            'HTTP_ROUTE', 'PLUGIN_LIFECYCLE', 'SCHEDULED_TASK', 'SERVICE_DECLARATION', 'UNRESOLVED_DECLARATION',
        ], $categories);
        self::assertSame('5.0.0', $v7['upstream_report']['schema_version']);
        self::assertCount($result->candidateCount, $result->scenarios);
        foreach ($result->scenarios as $scenario) {
            self::assertMatchesRegularExpression('/^qa-[a-f0-9]{32}$/', $scenario->id);
            self::assertNotEmpty($scenario->factIds || $scenario->unresolvedReferences);
            self::assertNotEmpty($scenario->evidence || $scenario->unresolvedReferences);
        }
    }

    public function testGenerationIsDeterministicBoundedAndDistinguishesUnavailableInput(): void
    {
        $report = [
            'analysis' => ['status' => 'COMPLETE'], 'facts' => [['id' => 'fact-route', 'evidence_id' => 'evidence-route']],
            'evidence' => [['id' => 'evidence-route', 'path' => 'src/Controller.php', 'start_line' => 3, 'end_line' => 7]],
            'platform' => ['routes' => [
                ['name' => 'first', 'fact_id' => 'fact-route'], ['name' => 'second', 'fact_id' => 'fact-route'],
            ]], 'unresolved' => [],
        ];
        $generator = new QaScenarioGenerator(new ShopwareQaScenarioRules(1));
        $first = $generator->generate($report);
        $second = $generator->generate($report);
        self::assertSame($first->toArray(), $second->toArray());
        self::assertSame('PARTIAL', $first->status);
        self::assertSame(1, $first->omittedCount);

        $report['analysis']['status'] = 'NOT_ANALYZED';
        $unavailable = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($report);
        self::assertSame('NOT_ANALYZED', $unavailable->status);
        self::assertSame([], $unavailable->scenarios);
    }

    public function testSourceOnlyReportDistinguishesNoSupportedFindingsFromUnavailableAnalysis(): void
    {
        $generator = new QaScenarioGenerator(new ShopwareQaScenarioRules());
        $result = $generator->generate(['analysis' => ['status' => 'COMPLETE'], 'facts' => [], 'evidence' => [], 'platform' => [], 'unresolved' => []]);
        self::assertSame('COMPLETE', $result->status);
        self::assertSame('NO_SUPPORTED_FINDINGS', $result->resultKind);
        self::assertSame([], $result->scenarios);
    }

    public function testAiFailureStatusDoesNotSuppressUpstreamStaticRecommendations(): void
    {
        $report = [
            'schema_version' => '6.0.0', 'target' => 'fixture', 'analysis' => ['status' => 'PARTIAL', 'upstream_status' => 'COMPLETE'],
            'facts' => [['id' => 'fact-command', 'evidence_id' => 'evidence-command']],
            'evidence' => [['id' => 'evidence-command', 'path' => 'src/Command.php', 'start_line' => 1, 'end_line' => 8]],
            'platform' => ['commands' => [['name' => 'fixture:check', 'fact_id' => 'fact-command']]], 'unresolved' => [],
            'ai' => ['status' => 'FAILED'],
        ];
        $qa = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($report);
        self::assertSame('COMPLETE', $qa->status);
        self::assertSame('CONSOLE_COMMAND', $qa->scenarios[0]->category);
        $v7 = (new QaReport($report, $qa))->toArray();
        self::assertSame('FAILED', $v7['analysis']['ai_status']);
        self::assertSame('PARTIAL', $v7['analysis']['status']);
    }

    public function testTargetDerivedMarkdownIsRenderedAsLiteralAndEvidenceMismatchIsRejected(): void
    {
        $report = [
            'schema_version' => '4.0.0', 'target' => 'fixture', 'analysis' => ['status' => 'COMPLETE'],
            'facts' => [['id' => 'fact-route', 'evidence_id' => 'evidence-route']],
            'evidence' => [['id' => 'evidence-route', 'path' => 'src/Controller.php', 'start_line' => 3, 'end_line' => 7]],
            'unresolved' => [],
            'platform' => ['routes' => [[
                'name' => '# Route <script>alert(1)</script> [link](https://bad.invalid)', 'path' => '/literal', 'fact_id' => 'fact-route',
            ]]],
        ];
        $result = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($report);
        $wrapped = (new QaReport($report, $result))->toArray();
        $markdown = (new MarkdownReportRenderer())->renderReport($wrapped);
        self::assertStringNotContainsString('<script>', $markdown);
        self::assertStringNotContainsString('](https://bad.invalid)', $markdown);
        self::assertStringContainsString('\\# Route', $markdown);

        $scenario = new QaScenario(
            'qa-' . str_repeat('a', 32),
            'HTTP_ROUTE',
            'Invalid evidence',
            'A test record.',
            [],
            ['Review in staging.'],
            'Does it resolve?',
            [],
            ['fact-route'],
            [['evidence_id' => 'wrong-evidence', 'path' => 'src/Elsewhere.php', 'start_line' => 1, 'end_line' => 2]],
        );
        $invalid = new QaGenerationResult('COMPLETE', [$scenario], 1, 0, []);
        $this->expectException(\LogicException::class);
        new QaReport($report, $invalid);
    }
}
