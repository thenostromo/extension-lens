<?php

declare(strict_types=1);

use ExtensionLens\Ai\AiAnalysisService;
use ExtensionLens\Ai\AiContextBuilder;
use ExtensionLens\Ai\AiContextLimits;
use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\AiReport;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Source\SourceScanner;
use ExtensionLens\Tests\Support\MockedAiProvider;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$target = $root . '/fixtures/shopware/SyntheticIntegration';
$source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($target);
$platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
$v4 = (new AdvancedPlatformReport('fixtures/shopware/SyntheticIntegration', $source, $platform))->toArray();
$semanticInput = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
$semantic = new SemanticReport('fixtures/shopware/SyntheticIntegration', $source, $platform, (new SemanticAnalyzer())->analyze($semanticInput));
$v5 = $semantic->toArray();
$service = new AiAnalysisService(new AiContextBuilder(new AiContextLimits(maxExcerptBytes: 1200, maxExcerpts: 4, maxRequestBytes: 14000, maxObservations: 12)));
$ai = $service->analyze($v5, $source->ast->sourceIndex, \ExtensionLens\Ai\AiContextMode::SelectedSource, 'fixture-mock-v1', new MockedAiProvider(), true, 32768);
fwrite(STDOUT, (new JsonReportRenderer())->render(new AiReport($semantic, $ai)) . "\n");
