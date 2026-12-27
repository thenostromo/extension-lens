<?php

declare(strict_types=1);

use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Report;
use ExtensionLens\Report\SourceReport;
use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use Opis\JsonSchema\Validator;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Source\SourceScanner;
use ExtensionLens\Report\PlatformReport;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$renderer = new JsonReportRenderer();
$validator = new Validator();
$legacySchema = json_decode(file_get_contents($root . '/docs/schemas/report-v1.schema.json'), flags: JSON_THROW_ON_ERROR);
$legacyReport = json_decode($renderer->render(new Report('schema-validation-fixture')), flags: JSON_THROW_ON_ERROR);
$legacyResult = $validator->validate($legacyReport, $legacySchema);
$analysis = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root . '/fixtures/shopware/SyntheticPromotion');
$schema = json_decode(file_get_contents($root . '/docs/schemas/report-v2.schema.json'), flags: JSON_THROW_ON_ERROR);
$report = json_decode($renderer->render(new SourceReport('schema-validation-fixture', $analysis)), flags: JSON_THROW_ON_ERROR);
$result = $validator->validate($report, $schema);
$platform = (new ShopwareAnalyzer())->analyze($analysis, PlatformSelection::Auto);
$platformSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v3.schema.json'), flags: JSON_THROW_ON_ERROR);
$platformBase = (new ShopwareAnalyzer())->analyze($analysis, PlatformSelection::None);
$platformReport = json_decode($renderer->render(new PlatformReport('schema-validation-fixture', $analysis, $platformBase)), flags: JSON_THROW_ON_ERROR);
$platformResult = $validator->validate($platformReport, $platformSchema);
$advancedSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
$advancedReport = json_decode($renderer->render(new AdvancedPlatformReport('schema-validation-fixture', $analysis, $platform)), flags: JSON_THROW_ON_ERROR);
$advancedResult = $validator->validate($advancedReport, $advancedSchema);
$semanticAnalysis = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root . '/fixtures/shopware/SyntheticIntegration');
$semanticPlatform = (new ShopwareAnalyzer())->analyze($semanticAnalysis, PlatformSelection::Auto);
$semanticSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v5.schema.json'), flags: JSON_THROW_ON_ERROR);
$semanticInput = (new ShopwareSemanticInputFactory())->create($semanticAnalysis, $semanticPlatform);
$semanticReport = json_decode($renderer->render(new SemanticReport('fixtures/shopware/SyntheticIntegration', $semanticAnalysis, $semanticPlatform, (new SemanticAnalyzer())->analyze($semanticInput))), flags: JSON_THROW_ON_ERROR);
$semanticResult = $validator->validate($semanticReport, $semanticSchema);
$emptyTarget = sys_get_temp_dir() . '/extension-lens-schema-empty-' . bin2hex(random_bytes(5));
mkdir($emptyTarget);
$emptyAnalysis = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($emptyTarget);
$emptyPlatform = (new ShopwareAnalyzer())->analyze($emptyAnalysis, PlatformSelection::Auto);
$emptySemanticInput = (new ShopwareSemanticInputFactory())->create($emptyAnalysis, $emptyPlatform);
$emptySemanticReport = json_decode($renderer->render(new SemanticReport($emptyTarget, $emptyAnalysis, $emptyPlatform, (new SemanticAnalyzer())->analyze($emptySemanticInput))), flags: JSON_THROW_ON_ERROR);
$emptySemanticResult = $validator->validate($emptySemanticReport, $semanticSchema);
rmdir($emptyTarget);

if (!$legacyResult->isValid() || !$result->isValid() || !$platformResult->isValid() || !$advancedResult->isValid() || !$semanticResult->isValid() || !$emptySemanticResult->isValid()) {
    fwrite(STDERR, "A generated report does not satisfy its Draft 2020-12 schema.\n");
    exit(1);
}

fwrite(STDOUT, "Report schemas 1.0.0 through 5.0.0 validate against Draft 2020-12.\n");
