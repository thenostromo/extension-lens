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
        $httpTitles = array_column(array_values(array_filter($v7['qa']['scenarios'], static fn (array $scenario): bool => $scenario['category'] === 'HTTP_ROUTE')), 'title');
        self::assertSame([], array_values(array_filter($httpTitles, static fn (string $title): bool => str_contains($title, '/fixture'))), 'The fixture class-level route prefix must not become an endpoint QA scenario.');
        self::assertContains('Route: fixture.synthetic.item', $httpTitles);
        self::assertSame('5.0.0', $v7['upstream_report']['schema_version']);
        self::assertCount($result->candidateCount, $result->scenarios);
        foreach ($result->scenarios as $scenario) {
            self::assertMatchesRegularExpression('/^qa-[a-f0-9]{32}$/', $scenario->id);
            self::assertNotEmpty($scenario->factIds || $scenario->unresolvedReferences);
            self::assertNotEmpty($scenario->evidence || $scenario->unresolvedReferences);
        }
    }

    public function testSubscriberScenariosUseOnlyRelevantSubscriptionAndSubscriberFacts(): void
    {
        $report = [
            'analysis' => ['status' => 'COMPLETE'],
            'facts' => [
                ['id' => 'fact-subscriber', 'evidence_id' => 'ev-subscriber'],
                ['id' => 'fact-one', 'evidence_id' => 'ev-one'],
                ['id' => 'fact-two', 'evidence_id' => 'ev-two'],
                ['id' => 'fact-unrelated', 'evidence_id' => 'ev-unrelated'],
            ],
            'evidence' => [
                ['id' => 'ev-subscriber', 'path' => 'src/Subscriber.php', 'start_line' => 1, 'end_line' => 4],
                ['id' => 'ev-one', 'path' => 'src/Subscriber.php', 'start_line' => 8, 'end_line' => 8],
                ['id' => 'ev-two', 'path' => 'src/Subscriber.php', 'start_line' => 9, 'end_line' => 9],
                ['id' => 'ev-unrelated', 'path' => 'src/Other.php', 'start_line' => 1, 'end_line' => 3],
            ],
            'platform' => ['subscribers' => [[
                'class' => 'Fixture\\Subscriber', 'fact_id' => 'fact-subscriber', 'handler_fact_ids' => ['fact-unrelated'],
                'subscriptions' => [
                    ['event' => 'event.one', 'handler' => 'one', 'fact_id' => 'fact-one'],
                    ['event' => 'event.two', 'handler' => 'two', 'fact_id' => 'fact-two'],
                ],
            ]]],
            'unresolved' => [],
        ];
        $result = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($report);
        self::assertCount(2, $result->scenarios);
        foreach ($result->scenarios as $scenario) {
            self::assertCount(2, $scenario->factIds);
            self::assertNotContains('fact-unrelated', $scenario->factIds);
            self::assertCount(2, $scenario->evidence);
            self::assertNotContains('ev-unrelated', array_column($scenario->evidence, 'evidence_id'));
        }
        self::assertNotSame($result->scenarios[0]->factIds, $result->scenarios[1]->factIds);
    }

    public function testLongUnicodeValuesAndManyDeclarationsStaySchemaBounded(): void
    {
        $facts = [];
        $evidence = [];
        $routes = [];
        for ($i = 0; $i < 150; ++$i) {
            $id = 'fact-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $evidenceId = 'ev-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $facts[] = ['id' => $id, 'evidence_id' => $evidenceId];
            $evidence[] = ['id' => $evidenceId, 'path' => 'src/Controller.php', 'start_line' => $i + 1, 'end_line' => $i + 2];
            $routes[] = [
                'controller' => 'Fixture\\Controller', 'method' => 'method' . $i, 'name' => str_repeat('route-é-', 700),
                'path' => '/literal/' . $i, 'methods' => ['GET'], 'fact_id' => $id,
            ];
        }
        $facts[] = ['id' => 'fact-' . str_repeat('é', 600), 'evidence_id' => 'ev-long'];
        $evidence[] = ['id' => 'ev-long', 'path' => 'src/Long.php', 'start_line' => 1, 'end_line' => 2];
        $routes[] = ['controller' => 'Fixture\\Controller', 'method' => 'show', 'name' => 'long id', 'fact_id' => $facts[array_key_last($facts)]['id']];
        $report = ['analysis' => ['status' => 'COMPLETE'], 'facts' => $facts, 'evidence' => $evidence, 'platform' => ['routes' => $routes], 'unresolved' => []];
        $result = (new QaScenarioGenerator(new ShopwareQaScenarioRules(25)))->generate($report);
        $wrapped = (new QaReport($report, $result))->toArray();
        self::assertSame(151, $result->candidateCount);
        self::assertSame(126, $result->omittedCount);
        self::assertSame('PARTIAL', $result->status);
        self::assertCount(25, $result->scenarios);
        foreach ($result->scenarios as $scenario) {
            self::assertLessThanOrEqual(300, preg_match_all('/./us', $scenario->title));
            self::assertSame(1, preg_match('//u', $scenario->title));
        }
        self::assertSame('7.0.0', $wrapped['schema_version']);
    }

    public function testScenarioWithMoreThanOneHundredNestedFactReferencesIsOmittedWithExactCoverage(): void
    {
        $facts = [];
        $evidence = [];
        $tags = [];
        for ($i = 0; $i < 125; ++$i) {
            $id = 'fact-tag-' . $i;
            $evidenceId = 'ev-tag-' . $i;
            $facts[] = ['id' => $id, 'evidence_id' => $evidenceId];
            $evidence[] = ['id' => $evidenceId, 'path' => 'src/Services.php', 'start_line' => $i + 1, 'end_line' => $i + 1];
            $tags[] = ['name' => 'fixture.tag.' . $i, 'fact_id' => $id];
        }
        $report = [
            'analysis' => ['status' => 'COMPLETE'],
            'facts' => $facts,
            'evidence' => $evidence,
            'platform' => ['services' => [['id' => 'fixture.service', 'fact_id' => 'fact-tag-0', 'tags' => $tags]]],
            'unresolved' => [],
        ];
        $result = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($report);
        self::assertSame([], $result->scenarios);
        self::assertSame(1, $result->candidateCount);
        self::assertSame(1, $result->omittedCount);
        self::assertSame('SCENARIOS_OMITTED_BY_LIMIT', $result->resultKind);
        self::assertSame('PARTIAL', $result->status);
        $wrapped = (new QaReport($report, $result))->toArray();
        self::assertSame(1, $wrapped['qa']['coverage']['candidate_count']);
        self::assertSame(1, $wrapped['qa']['coverage']['omitted_count']);
    }

    public function testQaReportRejectsUnrelatedEvidenceDuplicatesAndInconsistentCoverage(): void
    {
        $report = [
            'analysis' => ['status' => 'COMPLETE'],
            'facts' => [['id' => 'fact-a', 'evidence_id' => 'ev-a']],
            'evidence' => [
                ['id' => 'ev-a', 'path' => 'src/A.php', 'start_line' => 1, 'end_line' => 2],
                ['id' => 'ev-b', 'path' => 'src/B.php', 'start_line' => 4, 'end_line' => 5],
            ],
            'unresolved' => [], 'platform' => [],
        ];
        $scenario = new QaScenario('qa-' . str_repeat('a', 32), 'HTTP_ROUTE', 'Route', 'Review route.', [], ['Review in staging.'], 'Does it resolve?', [], ['fact-a'], [
            ['evidence_id' => 'ev-a', 'path' => 'src/A.php', 'start_line' => 1, 'end_line' => 2],
            ['evidence_id' => 'ev-b', 'path' => 'src/B.php', 'start_line' => 4, 'end_line' => 5],
        ]);
        try {
            new QaReport($report, new QaGenerationResult('COMPLETE', [$scenario], 1, 0, []));
            self::fail('Unrelated evidence must be rejected.');
        } catch (\LogicException) {
            self::assertTrue(true);
        }

        $duplicate = new QaScenario('qa-' . str_repeat('b', 32), 'HTTP_ROUTE', 'Route', 'Review route.', [], ['Review in staging.'], 'Does it resolve?', [], ['fact-a', 'fact-a'], [
            ['evidence_id' => 'ev-a', 'path' => 'src/A.php', 'start_line' => 1, 'end_line' => 2],
        ]);
        try {
            new QaReport($report, new QaGenerationResult('COMPLETE', [$duplicate], 1, 0, []));
            self::fail('Duplicate fact references must be rejected.');
        } catch (\LogicException) {
            self::assertTrue(true);
        }

        $single = new QaScenario('qa-' . str_repeat('c', 32), 'HTTP_ROUTE', 'Route', 'Review route.', [], ['Review in staging.'], 'Does it resolve?', [], ['fact-a'], [
            ['evidence_id' => 'ev-a', 'path' => 'src/A.php', 'start_line' => 1, 'end_line' => 2],
        ]);
        $this->expectException(\LogicException::class);
        new QaReport($report, new QaGenerationResult('COMPLETE', [$single], 3, 0, []));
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
