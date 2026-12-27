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
$semanticV4 = (new AdvancedPlatformReport('fixtures/shopware/SyntheticIntegration', $semanticAnalysis, $semanticPlatform))->toArray();
$semanticSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v5.schema.json'), flags: JSON_THROW_ON_ERROR);
$semanticInput = (new ShopwareSemanticInputFactory())->create($semanticAnalysis, $semanticPlatform, $semanticV4['analysis']['status']);
$semanticReport = json_decode($renderer->render(new SemanticReport('fixtures/shopware/SyntheticIntegration', $semanticAnalysis, $semanticPlatform, (new SemanticAnalyzer())->analyze($semanticInput))), flags: JSON_THROW_ON_ERROR);
$semanticResult = $validator->validate($semanticReport, $semanticSchema);
$examplePath = $root . '/docs/examples/report-v5-semantic.json';
$exampleContent = file_get_contents($examplePath);
if (!is_string($exampleContent) || preg_match('//u', $exampleContent) !== 1) {
    fwrite(STDERR, "The committed v5 report example is not valid UTF-8.\n");
    exit(1);
}
$exampleReport = json_decode($exampleContent, flags: JSON_THROW_ON_ERROR);
$exampleResult = $validator->validate($exampleReport, $semanticSchema);
$process = proc_open(
    [PHP_BINARY, $root . '/bin/extension-lens', 'analyze', 'fixtures/shopware/SyntheticIntegration', '--semantic=static'],
    [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $root,
);
if (!is_resource($process)) {
    fwrite(STDERR, "Unable to run the CLI for v5 example comparison.\n");
    exit(1);
}
$cliOutput = stream_get_contents($pipes[1]);
$cliError = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$cliExitCode = proc_close($process);
if ($cliExitCode !== 0 || $cliError !== '' || $cliOutput !== $exampleContent) {
    fwrite(STDERR, "The committed v5 report example does not match deterministic CLI output.\n");
    exit(1);
}
$emptyTarget = sys_get_temp_dir() . '/extension-lens-schema-empty-' . bin2hex(random_bytes(5));
mkdir($emptyTarget);
$emptyAnalysis = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($emptyTarget);
$emptyPlatform = (new ShopwareAnalyzer())->analyze($emptyAnalysis, PlatformSelection::Auto);
$emptyV4 = (new AdvancedPlatformReport($emptyTarget, $emptyAnalysis, $emptyPlatform))->toArray();
$emptySemanticInput = (new ShopwareSemanticInputFactory())->create($emptyAnalysis, $emptyPlatform, $emptyV4['analysis']['status']);
$emptySemanticReport = json_decode($renderer->render(new SemanticReport($emptyTarget, $emptyAnalysis, $emptyPlatform, (new SemanticAnalyzer())->analyze($emptySemanticInput))), flags: JSON_THROW_ON_ERROR);
$emptySemanticResult = $validator->validate($emptySemanticReport, $semanticSchema);
rmdir($emptyTarget);

if (!$legacyResult->isValid() || !$result->isValid() || !$platformResult->isValid() || !$advancedResult->isValid() || !$semanticResult->isValid() || !$exampleResult->isValid() || !$emptySemanticResult->isValid()) {
    fwrite(STDERR, "A generated report does not satisfy its Draft 2020-12 schema.\n");
    exit(1);
}

fwrite(STDOUT, "Report schemas 1.0.0 through 5.0.0 and the committed v5 CLI example validate against Draft 2020-12.\n");
