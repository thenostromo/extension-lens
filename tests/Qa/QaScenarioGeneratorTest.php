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
use Opis\JsonSchema\Resolvers\SchemaResolver;
use Opis\JsonSchema\Validator;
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
        $eventScenario = array_values(array_filter($v7['qa']['scenarios'], static fn (array $scenario): bool => $scenario['category'] === 'EVENT_SUBSCRIBER'))[0];
        self::assertStringContainsString('Review the declared handler and its side effects before dispatching the event.', implode(' ', $eventScenario['steps']));
        self::assertSame('5.0.1', $v7['upstream_report']['schema_version']);
        self::assertCount($result->candidateCount, $result->scenarios);
        foreach ($result->scenarios as $scenario) {
            self::assertMatchesRegularExpression('/^qa-[a-f0-9]{32}$/', $scenario->id);
            self::assertNotEmpty($scenario->factIds || $scenario->unresolvedReferences);
            self::assertNotEmpty($scenario->evidence || $scenario->unresolvedReferences);
        }
        $httpScenarios = array_values(array_filter($v7['qa']['scenarios'], static fn (array $scenario): bool => $scenario['category'] === 'HTTP_ROUTE'));
        foreach ($httpScenarios as $scenario) {
            if (str_starts_with($scenario['title'], 'Route import:')) {
                self::assertStringContainsString('exact registry-confirmed paths and HTTP methods', implode(' ', $scenario['steps']));
                self::assertStringNotContainsString('Exercise any resulting route', implode(' ', $scenario['steps']));
                continue;
            }
            self::assertStringContainsString('only to a path and HTTP method confirmed by the effective route registry', implode(' ', $scenario['steps']));
            self::assertStringNotContainsString('requests against the declared path', implode(' ', $scenario['steps']));
        }
        $dalScenarios = array_values(array_filter($v7['qa']['scenarios'], static fn (array $scenario): bool => $scenario['category'] === 'DAL_INTEGRATION'));
        self::assertStringContainsString('storage_name=label', implode(' ', array_column($dalScenarios, 'reason')));
        self::assertStringContainsString('property_name=label', implode(' ', array_column($dalScenarios, 'reason')));
        self::assertStringContainsString('type=StringField', implode(' ', array_column($dalScenarios, 'reason')));
        self::assertStringContainsString('related_definition_class=Fixture\\SyntheticIntegration\\Data\\RecordDefinition', implode(' ', array_column($dalScenarios, 'reason')));
        $taskScenarios = array_values(array_filter($v7['qa']['scenarios'], static fn (array $scenario): bool => $scenario['category'] === 'SCHEDULED_TASK'));
        self::assertStringContainsString('RebuildTaskHandler::run()', implode(' ', array_column($taskScenarios, 'reason')));
        $taskLimitations = array_merge(...array_map(static fn (array $scenario): array => $scenario['limitations'], $taskScenarios));
        self::assertStringContainsString('does not establish runtime scheduling or dispatch', implode(' ', $taskLimitations));
    }

    public function testRoundRobinSelectionRepresentsCategoriesAndRedistributesUnusedCapacity(): void
    {
        $report = $this->budgetReport();
        $report['platform']['routes'] = [['name' => 'route-one', 'controller' => 'Fixture\\Controller', 'method' => 'show', 'fact_id' => 'fact-a']];
        $report['platform']['commands'] = [
            ['name' => 'fixture:first', 'fact_id' => 'fact-a'],
            ['name' => 'fixture:second', 'fact_id' => 'fact-a'],
        ];
        for ($index = 0; $index < 20; ++$index) {
            $report['platform']['dal'][] = ['kind' => 'ENTITY_DEFINITION', 'entity_name' => 'fixture_' . $index, 'fact_id' => 'fact-a'];
        }

        $first = (new ShopwareQaScenarioRules(10))->generate($report);
        $second = (new ShopwareQaScenarioRules(10))->generate($report);
        $counts = array_count_values(array_map(static fn (QaScenario $scenario): string => $scenario->category, $first->scenarios));

        self::assertSame($first->toArray(), $second->toArray());
        self::assertSame(['HTTP_ROUTE' => 1, 'CONSOLE_COMMAND' => 2, 'DAL_INTEGRATION' => 7], $counts);
        self::assertSame(23, $first->candidateCount);
        self::assertSame(13, $first->omittedCount);
        self::assertSame('PARTIAL', $first->status);
    }

    public function testCategoryRepresentationSurvivesIntermediateSaturation(): void
    {
        $report = $this->budgetReport();
        $report['platform']['routes'] = [['name' => 'first-route', 'controller' => 'Fixture\\Controller', 'method' => 'show', 'fact_id' => 'fact-a']];
        $report['platform']['commands'] = [['name' => 'fixture:run', 'fact_id' => 'fact-a']];
        for ($index = 0; $index < 1100; ++$index) {
            $report['platform']['dal'][] = ['kind' => 'ENTITY_DEFINITION', 'entity_name' => 'entity_' . $index, 'fact_id' => 'fact-a'];
        }
        // Services are processed after DAL records and must not be starved by them.
        $report['platform']['services'] = [
            ['kind' => 'alias', 'id' => 'service.first', 'fact_id' => 'fact-a'],
            ['kind' => 'alias', 'id' => 'service.second', 'fact_id' => 'fact-a'],
        ];

        $rules = new ShopwareQaScenarioRules(100);
        $first = $rules->generate($report);
        $second = $rules->generate($report);
        $counts = array_count_values(array_map(static fn (QaScenario $scenario): string => $scenario->category, $first->scenarios));

        self::assertSame($first->toArray(), $second->toArray());
        self::assertSame(['HTTP_ROUTE' => 1, 'CONSOLE_COMMAND' => 1, 'DAL_INTEGRATION' => 96, 'SERVICE_DECLARATION' => 2], $counts);
        self::assertSame(1104, $first->candidateCount);
        self::assertSame(1004, $first->omittedCount);
        self::assertCount(100, $first->scenarios);
        self::assertSame('PARTIAL', $first->status);
        self::assertSame('SERVICE_DECLARATION', $first->scenarios[array_key_last($first->scenarios)]->category);
        self::assertSame($first->candidateCount, count($first->scenarios) + $first->omittedCount);
    }

    public function testOutputLimitsUseStableCategoryTieBreakingAndRespectCandidateCounts(): void
    {
        $report = $this->budgetReport();
        $report['platform'] = [
            'routes' => [['name' => 'route', 'controller' => 'Fixture\\Controller', 'method' => 'show', 'fact_id' => 'fact-a']],
            'subscribers' => [['class' => 'Fixture\\Subscriber', 'fact_id' => 'fact-a', 'subscriptions' => [['event' => 'fixture.event', 'handler' => 'onEvent', 'fact_id' => 'fact-a']]]],
            'commands' => [['name' => 'fixture:run', 'fact_id' => 'fact-a']],
            'scheduled_tasks' => [['task_class' => 'Fixture\\Task', 'technical_name' => 'fixture.task', 'fact_id' => 'fact-a']],
            'configuration' => [['name' => 'fixtureOption', 'fact_id' => 'fact-a']],
            'migrations' => [['class' => 'Fixture\\Migration', 'fact_id' => 'fact-a']],
            'dal' => [['kind' => 'ENTITY_DEFINITION', 'entity_name' => 'fixture_entity', 'fact_id' => 'fact-a']],
            'lifecycle' => [['method' => 'install', 'fact_id' => 'fact-a']],
            'services' => [['kind' => 'decorator', 'id' => 'fixture.service', 'fact_id' => 'fact-a']],
        ];

        foreach ([1, 2, 10, 100, 1000] as $limit) {
            $first = (new ShopwareQaScenarioRules($limit))->generate($report);
            $second = (new ShopwareQaScenarioRules($limit))->generate($report);
            self::assertSame($first->toArray(), $second->toArray());
            self::assertCount(min($limit, 9), $first->scenarios);
            self::assertSame(9, $first->candidateCount);
            self::assertSame(9 - min($limit, 9), $first->omittedCount);
            self::assertSame($first->candidateCount, count($first->scenarios) + $first->omittedCount);
        }

        $one = (new ShopwareQaScenarioRules(1))->generate($report);
        self::assertSame('HTTP_ROUTE', $one->scenarios[0]->category);
        $two = (new ShopwareQaScenarioRules(2))->generate($report);
        self::assertSame(['HTTP_ROUTE', 'EVENT_SUBSCRIBER'], array_column(array_map(static fn (QaScenario $scenario): array => $scenario->toArray(), $two->scenarios), 'category'));
        self::assertSame('COMPLETE', (new ShopwareQaScenarioRules(1000))->generate($report)->status);
    }

    public function testOnlyOneEligibleCategoryIsNotArtificiallyLimitedByBalancing(): void
    {
        $report = $this->budgetReport();
        for ($index = 0; $index < 150; ++$index) {
            $report['platform']['dal'][] = ['kind' => 'ENTITY_DEFINITION', 'entity_name' => 'single_' . $index, 'fact_id' => 'fact-a'];
        }
        $result = (new ShopwareQaScenarioRules(100))->generate($report);
        self::assertSame(['DAL_INTEGRATION' => 100], array_count_values(array_map(static fn (QaScenario $scenario): string => $scenario->category, $result->scenarios)));
        self::assertSame(150, $result->candidateCount);
        self::assertSame(50, $result->omittedCount);
        self::assertSame('PARTIAL', $result->status);
    }

    public function testAllCandidatesFitAtTheLimitAndDuplicatesAreDeduplicated(): void
    {
        $report = $this->budgetReport();
        $route = ['name' => 'one', 'controller' => 'Fixture\\Controller', 'method' => 'show', 'fact_id' => 'fact-a'];
        $report['platform']['routes'] = [$route, $route];
        $result = (new ShopwareQaScenarioRules(1))->generate($report);
        self::assertSame(1, $result->candidateCount);
        self::assertSame(1, count($result->scenarios));
        self::assertSame(0, $result->omittedCount);
        self::assertSame('COMPLETE', $result->status);
    }

    public function testInvalidEvidenceReferenceIsCountedAsAnOmission(): void
    {
        $report = $this->budgetReport();
        $report['platform']['routes'] = [
            ['name' => 'unresolved evidence route', 'controller' => 'Fixture\\Controller', 'method' => 'show', 'fact_id' => 'missing-fact'],
        ];
        $result = (new ShopwareQaScenarioRules())->generate($report);
        self::assertSame([], $result->scenarios);
        self::assertSame(1, $result->candidateCount);
        self::assertSame(1, $result->omittedCount);
        self::assertSame('PARTIAL', $result->status);
        self::assertStringContainsString('Evidence validation', implode(' ', $result->limitations));
    }

    public function testOversizedEvidencePathIsOmittedWithoutShorteningItsReference(): void
    {
        $report = $this->budgetReport();
        $report['evidence'][0]['path'] = 'src/' . str_repeat('x', 1024);
        $report['platform']['routes'] = [
            ['name' => 'long evidence path', 'controller' => 'Fixture\\Controller', 'method' => 'show', 'fact_id' => 'fact-a'],
        ];
        $result = (new ShopwareQaScenarioRules())->generate($report);
        self::assertSame([], $result->scenarios);
        self::assertSame(1, $result->candidateCount);
        self::assertSame(1, $result->omittedCount);
        self::assertSame('PARTIAL', $result->status);
    }

    public function testBalancedReportsValidateForV4V5AndMockedV6AndRenderDeterministically(): void
    {
        $root = dirname(__DIR__, 2);
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root . '/fixtures/shopware/SyntheticIntegration');
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $v4 = (new AdvancedPlatformReport('fixture', $source, $platform))->toArray();
        $semanticInput = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
        $v5 = (new SemanticReport('fixture', $source, $platform, (new SemanticAnalyzer())->analyze($semanticInput)))->toArray();
        $v6QaJson = (string) file_get_contents($root . '/docs/examples/report-v7.0.1-qa-ai-mocked.json');
        $v6Qa = json_decode($v6QaJson, true, flags: JSON_THROW_ON_ERROR);
        $renderer = new MarkdownReportRenderer();

        foreach ([$v4, $v5] as $upstream) {
            $generation = (new QaScenarioGenerator(new ShopwareQaScenarioRules(5)))->generate($upstream);
            $wrapped = (new QaReport($upstream, $generation))->toArray();
            $this->assertV7SchemaValid($wrapped);
            self::assertSame($upstream, $wrapped['upstream_report']);
            $markdown = $renderer->renderReport($wrapped);
            self::assertSame($markdown, $renderer->renderReport($wrapped));
            self::assertStringContainsString('## Recommended QA checks', $markdown);
        }

        $this->assertV7SchemaValid(json_decode($v6QaJson, flags: JSON_THROW_ON_ERROR));
        self::assertSame('6.0.0', $v6Qa['upstream_report']['schema_version']);
        $v6Markdown = $renderer->renderReport($v6Qa);
        self::assertSame($v6Markdown, $renderer->renderReport($v6Qa));
        self::assertStringContainsString('## Recommended QA checks', $v6Markdown);
    }

    public function testQaTextBoundsRejectTrailingNewlineAndAcceptExactUnicodeMaximum(): void
    {
        $upstream = [
            'analysis' => ['status' => 'COMPLETE'],
            'facts' => [['id' => 'fact-a', 'evidence_id' => 'ev-a']],
            'evidence' => [['id' => 'ev-a', 'path' => 'src/Route.php', 'start_line' => 1, 'end_line' => 2]],
            'platform' => [],
            'unresolved' => [],
        ];
        $exact = new QaScenario(
            'qa-' . str_repeat('a', 32),
            'HTTP_ROUTE',
            str_repeat('界', 300),
            str_repeat('é', 2000),
            [],
            [],
            'Question',
            [],
            ['fact-a'],
            [['evidence_id' => 'ev-a', 'path' => 'src/Route.php', 'start_line' => 1, 'end_line' => 2]],
        );
        $valid = new QaReport($upstream, new QaGenerationResult('COMPLETE', [$exact], 1, 0, []))->toArray();
        self::assertSame(300, preg_match_all('/./us', $valid['qa']['scenarios'][0]['title']));
        self::assertSame(2000, preg_match_all('/./us', $valid['qa']['scenarios'][0]['reason']));

        $newline = new QaScenario(
            'qa-' . str_repeat('b', 32),
            'HTTP_ROUTE',
            str_repeat('a', 300) . "\n",
            'Reason',
            [],
            [],
            'Question',
            [],
            ['fact-a'],
            [['evidence_id' => 'ev-a', 'path' => 'src/Route.php', 'start_line' => 1, 'end_line' => 2]],
        );
        $this->expectException(\LogicException::class);
        new QaReport($upstream, new QaGenerationResult('COMPLETE', [$newline], 1, 0, []));
    }

    public function testScannerGeneratedUpstreamWithAdversarialUnicodeRouteTextProducesBoundedSchemaValidV7(): void
    {
        $upstream = $this->syntheticSemanticReport();
        $routeIndex = array_key_first($upstream['platform']['routes']);
        self::assertIsInt($routeIndex);
        $upstream['platform']['routes'][$routeIndex]['name'] = str_repeat('界', 300) . "\n";
        $result = (new QaScenarioGenerator(new ShopwareQaScenarioRules()))->generate($upstream);
        $v7 = (new QaReport($upstream, $result))->toArray();
        $routeScenario = array_values(array_filter($v7['qa']['scenarios'], static fn (array $scenario): bool => $scenario['category'] === 'HTTP_ROUTE' && !str_starts_with($scenario['title'], 'Route import:')))[0];

        self::assertSame(1, preg_match('//u', $routeScenario['title']));
        self::assertLessThanOrEqual(300, preg_match_all('/./us', $routeScenario['title']));
        self::assertStringEndsWith('…', $routeScenario['title']);
        self::assertContains('One or more recommendation text fields were safely shortened to fit the report contract.', $routeScenario['limitations']);
        $this->assertV7SchemaValid($v7);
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
        self::assertSame('7.0.1', $wrapped['schema_version']);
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

    /** @return array<string, mixed> */
    private function syntheticSemanticReport(): array
    {
        $root = dirname(__DIR__, 2);
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root . '/fixtures/shopware/SyntheticIntegration');
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $v4 = (new AdvancedPlatformReport('fixture', $source, $platform))->toArray();
        $semanticInput = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
        return (new SemanticReport('fixture', $source, $platform, (new SemanticAnalyzer())->analyze($semanticInput)))->toArray();
    }

    /** @return array<string, mixed> */
    private function budgetReport(): array
    {
        return [
            'analysis' => ['status' => 'COMPLETE'],
            'facts' => [['id' => 'fact-a', 'evidence_id' => 'evidence-a']],
            'evidence' => [['id' => 'evidence-a', 'path' => 'src/Fixture.php', 'start_line' => 1, 'end_line' => 10]],
            'platform' => [],
            'unresolved' => [],
        ];
    }

    /** @param array<string, mixed>|object $report */
    private function assertV7SchemaValid(array|object $report): void
    {
        $resolver = new SchemaResolver();
        foreach (['report-v4.schema.json', 'report-v5.0.1.schema.json', 'report-v6.schema.json'] as $activeSchemaFile) {
            $resolver->registerRaw(json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/' . $activeSchemaFile), flags: JSON_THROW_ON_ERROR));
        }
        $validator = new Validator();
        $validator->setResolver($resolver);
        $schema = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v7.0.1.schema.json'), flags: JSON_THROW_ON_ERROR);
        $serialized = is_array($report) ? json_decode(json_encode($report, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR) : $report;
        $validation = $validator->validate($serialized, $schema);
        $error = $validation->error();
        self::assertTrue($validation->isValid(), $error === null ? '' : $error->keyword() . ' ' . $error->message() . ' ' . json_encode($error->args()));
    }
}
