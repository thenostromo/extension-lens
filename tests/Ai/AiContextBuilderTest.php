<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiContextBuilder;
use ExtensionLens\Ai\AiContextLimits;
use ExtensionLens\Ai\AiContextMode;
use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Source\SourceScanner;
use PHPUnit\Framework\TestCase;

final class AiContextBuilderTest extends TestCase
{
    public function testFactsOnlyAndSelectedSourceUseBoundedDeterministicContext(): void
    {
        [$source, $report] = $this->fixture();
        $factsOnly = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($report, $source->ast->sourceIndex, AiContextMode::FactsOnly);
        $selected = (new AiContextBuilder(new AiContextLimits(700, 3, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource);

        self::assertSame([], json_decode($factsOnly->json, true, flags: JSON_THROW_ON_ERROR)['source_excerpts']);
        self::assertSame([], $factsOnly->selectedFiles);
        self::assertNotEmpty($selected->selectedFiles);
        self::assertLessThanOrEqual(3, count($selected->selectedFiles));
        foreach ($selected->selectedFiles as $file) {
            self::assertLessThanOrEqual(700, $file['bytes']);
            self::assertContains($file['evidence_id'], $selected->evidenceIds);
        }
        self::assertSame($selected->json, (new AiContextBuilder(new AiContextLimits(700, 3, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource)->json);
    }

    public function testCommonSecretValuesAreRedactedAndSensitiveFileCategoriesExcluded(): void
    {
        [$source, $report] = $this->fixture();
        $report['facts'][0]['details'] = (object) ['sample' => 'api_key="sk-123456789012345678901234"'];
        $context = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($report, $source->ast->sourceIndex, AiContextMode::FactsOnly);

        self::assertStringNotContainsString('sk-123456789012345678901234', $context->json);
        self::assertStringContainsString('[REDACTED]', $context->json);

        $sensitive = $report;
        $evidenceId = $sensitive['facts'][0]['evidence_id'];
        foreach ($sensitive['evidence'] as &$item) {
            if ($item['id'] === $evidenceId) {
                $item['path'] = 'config/secrets.json';
            }
        }
        unset($item);
        $excluded = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($sensitive, $source->ast->sourceIndex, AiContextMode::FactsOnly);
        self::assertNotContains($sensitive['facts'][0]['id'], $excluded->factIds);
        self::assertStringContainsString('Sensitive file category was excluded', implode(' ', $excluded->limitations));
    }

    /** @return array{\ExtensionLens\Analysis\SourceAnalysisResult, array<string, mixed>} */
    private function fixture(): array
    {
        $target = dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticIntegration';
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($target);
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $v4 = (new AdvancedPlatformReport('fixtures/shopware/SyntheticIntegration', $source, $platform))->toArray();
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
        $semantic = new SemanticReport('fixtures/shopware/SyntheticIntegration', $source, $platform, (new SemanticAnalyzer())->analyze($input));
        return [$source, $semantic->toArray()];
    }
}
