<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Semantic;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalysisResult;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Semantic\SemanticInput;
use ExtensionLens\Source\SourceScanner;
use PHPUnit\Framework\TestCase;

final class SemanticCapabilityAnalysisTest extends TestCase
{
    public function testSyntheticIntegrationFixtureCoversAllInitialCapabilityCategoriesAndStableRelationships(): void
    {
        [$source, $platform] = $this->analyzedFixture();
        $analyzer = new SemanticAnalyzer();
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform, $this->upstreamStatus($source, $platform));
        $first = $analyzer->analyze($input)->toArray();
        $second = $analyzer->analyze($input)->toArray();

        self::assertSame($first, $second);
        $categories = array_values(array_unique(array_column($first['capabilities'], 'category')));
        sort($categories);
        self::assertSame([
            'CLI_COMMAND', 'CONFIGURATION_ACCESS', 'DAL_INTEGRATION', 'DATABASE_MIGRATION', 'EVENT_DRIVEN_INTEGRATION',
            'HTTP_ENTRY_POINT', 'PLUGIN_LIFECYCLE', 'SCHEDULED_PROCESSING', 'SERVICE_DECORATION',
        ], $categories);
        self::assertContains('SUBSCRIBER_HANDLER', array_column($first['relationships'], 'kind'));
        self::assertContains('SCHEDULED_TASK_HANDLER', array_column($first['relationships'], 'kind'));
        self::assertContains('CONTROLLER_ROUTE', array_column($first['relationships'], 'kind'));
        self::assertContains('COMMAND_METHOD', array_column($first['relationships'], 'kind'));
        self::assertContains('DAL_EXTENSION_DEFINITION', array_column($first['relationships'], 'kind'));
        self::assertContains('SERVICE_DECORATION', array_column($first['relationships'], 'kind'));
        $routes = array_values(array_filter($first['capabilities'], static fn (array $capability): bool => $capability['category'] === 'HTTP_ENTRY_POINT'));
        self::assertCount(2, $routes);
        self::assertStringNotContainsString('path /fixture.', $routes[0]['description'] . $routes[1]['description']);
        $controllerRelationship = array_values(array_filter($first['relationships'], static fn (array $relationship): bool => $relationship['kind'] === 'CONTROLLER_ROUTE'))[0];
        self::assertSame('Fixture\\SyntheticIntegration\\Controller::show', $controllerRelationship['from']);
        self::assertStringContainsString('/item', $routes[0]['description'] . $routes[1]['description']);
        $directIds = array_fill_keys(array_map(static fn ($fact): string => $fact->id, [...$source->ast->facts, ...$platform->facts]), true);
        foreach ([...$first['capabilities'], ...$first['relationships']] as $record) {
            self::assertNotEmpty($record['supporting_fact_ids']);
            foreach ($record['supporting_fact_ids'] as $factId) {
                self::assertArrayHasKey($factId, $directIds);
            }
        }
    }

    public function testSemanticResultCapProducesDeterministicPartialCoverage(): void
    {
        [$source, $platform] = $this->analyzedFixture();
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform, $this->upstreamStatus($source, $platform));
        $result = (new SemanticAnalyzer(1, 1))->analyze($input);

        self::assertSame('PARTIAL', $result->status);
        self::assertTrue($result->limitReached);
        self::assertCount(1, $result->capabilities);
        self::assertCount(1, $result->relationships);
    }

    public function testSemanticAnalyzerRejectsMissingEmptyAndDuplicateFactRelationships(): void
    {
        $analyzer = new SemanticAnalyzer();
        $valid = $this->capability('cap-' . str_repeat('a', 40), ['fact-' . str_repeat('b', 64)]);
        $directIds = ['fact-' . str_repeat('b', 64)];

        foreach ([
            [[$this->capability('cap-' . str_repeat('c', 40), ['fact-' . str_repeat('d', 64)])], $directIds],
            [[$this->capability('cap-' . str_repeat('e', 40), [])], $directIds],
            [[$valid, $valid], $directIds],
        ] as [$capabilities, $facts]) {
            try {
                $analyzer->analyze(new SemanticInput('COMPLETE', $capabilities, [], [], false, $facts));
                self::fail('Expected semantic integrity validation to reject invalid records.');
            } catch (\LogicException) {
                self::assertTrue(true);
            }
        }
    }

    public function testMalformedEmptyServicesXmlKeepsSemanticAndV4CoveragePartial(): void
    {
        $root = sys_get_temp_dir() . '/extension-lens-malformed-services-' . bin2hex(random_bytes(5));
        mkdir($root . '/src/Resources/config', 0777, true);
        file_put_contents($root . '/composer.json', '{"name":"fixture/malformed","type":"shopware-platform-plugin"}');
        file_put_contents($root . '/src/Example.php', "<?php\nnamespace Fixture;\nfinal class Example {}\n");
        file_put_contents($root . '/src/Resources/config/services.xml', '');
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
            $upstreamStatus = (new AdvancedPlatformReport($root, $source, $platform))->toArray()['analysis']['status'];
            $input = (new ShopwareSemanticInputFactory())->create($source, $platform, $upstreamStatus);
            $semantic = (new SemanticAnalyzer())->analyze($input);

            self::assertNotEmpty($source->ast->facts);
            self::assertSame('PARTIAL', $upstreamStatus);
            self::assertSame('PARTIAL', $semantic->status);
        } finally {
            unlink($root . '/src/Resources/config/services.xml');
            unlink($root . '/src/Example.php');
            unlink($root . '/composer.json');
            rmdir($root . '/src/Resources/config');
            rmdir($root . '/src/Resources');
            rmdir($root . '/src');
            rmdir($root);
        }
    }

    public function testSerializedReportRejectsSemanticFactsAbsentFromItsDirectFactCollection(): void
    {
        [$source, $platform] = $this->analyzedFixture();
        $claim = $this->capability('cap-' . str_repeat('f', 40), ['fact-' . str_repeat('0', 64)]);
        $semantic = new SemanticAnalysisResult('COMPLETE', [$claim], [], [], false);

        $this->expectException(\LogicException::class);
        (new SemanticReport('fixture', $source, $platform, $semantic))->toArray();
    }

    /** @return array{\ExtensionLens\Analysis\SourceAnalysisResult, \ExtensionLens\Platform\Shopware\PlatformAnalysisResult} */
    private function analyzedFixture(): array
    {
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze(dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticIntegration');

        return [$source, (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto)];
    }

    private function upstreamStatus(\ExtensionLens\Analysis\SourceAnalysisResult $source, \ExtensionLens\Platform\Shopware\PlatformAnalysisResult $platform): string
    {
        return (new AdvancedPlatformReport('fixtures/shopware/SyntheticIntegration', $source, $platform))->toArray()['analysis']['status'];
    }

    /** @param list<string> $factIds @return array{id: string, category: string, title: string, description: string, related_components: list<string>, supporting_fact_ids: list<string>, limitations: list<string>} */
    private function capability(string $id, array $factIds): array
    {
        return ['id' => $id, 'category' => 'HTTP_ENTRY_POINT', 'title' => 'Route', 'description' => 'Literal route.', 'related_components' => [], 'supporting_fact_ids' => $factIds, 'limitations' => []];
    }
}
