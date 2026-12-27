<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Semantic;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Source\SourceScanner;
use PHPUnit\Framework\TestCase;

final class SemanticAnalyzerTest extends TestCase
{
    public function testSyntheticIntegrationFixtureCoversAllInitialCapabilityCategoriesAndStableRelationships(): void
    {
        [$source, $platform] = $this->analyzedFixture();
        $analyzer = new SemanticAnalyzer();
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform);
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
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform);
        $result = (new SemanticAnalyzer(1, 1))->analyze($input);

        self::assertSame('PARTIAL', $result->status);
        self::assertTrue($result->limitReached);
        self::assertCount(1, $result->capabilities);
        self::assertCount(1, $result->relationships);
    }

    /** @return array{\ExtensionLens\Analysis\SourceAnalysisResult, \ExtensionLens\Platform\Shopware\PlatformAnalysisResult} */
    private function analyzedFixture(): array
    {
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze(dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticIntegration');

        return [$source, (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto)];
    }
}
