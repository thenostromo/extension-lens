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
use Opis\JsonSchema\Resolvers\SchemaResolver;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$renderer = new JsonReportRenderer();
$validator = new Validator();
$schemaResolver = new SchemaResolver();
foreach (['report-v4.schema.json', 'report-v5.0.1.schema.json', 'report-v6.schema.json'] as $activeSchemaFile) {
    $schemaResolver->registerRaw(json_decode(file_get_contents($root . '/docs/schemas/' . $activeSchemaFile), flags: JSON_THROW_ON_ERROR));
}
$schemaResolver->registerRaw(json_decode(file_get_contents($root . '/docs/schemas/report-v5.0.1.schema.json'), flags: JSON_THROW_ON_ERROR));
$validator->setResolver($schemaResolver);
$qaSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v7.0.1.schema.json'), flags: JSON_THROW_ON_ERROR);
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
$semanticSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v5.0.1.schema.json'), flags: JSON_THROW_ON_ERROR);
$historicalSemanticSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v5.schema.json'), flags: JSON_THROW_ON_ERROR);
$semanticInput = (new ShopwareSemanticInputFactory())->create($semanticAnalysis, $semanticPlatform, $semanticV4['analysis']['status']);
$semanticReport = json_decode($renderer->render(new SemanticReport('fixtures/shopware/SyntheticIntegration', $semanticAnalysis, $semanticPlatform, (new SemanticAnalyzer())->analyze($semanticInput))), flags: JSON_THROW_ON_ERROR);
$semanticResult = $validator->validate($semanticReport, $semanticSchema);
$completeSemanticProcess = proc_open([PHP_BINARY, $root . '/bin/extension-lens', 'analyze', 'fixtures/shopware/SyntheticComplete', '--platform=shopware', '--semantic=static'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $completeSemanticPipes, $root);
if (!is_resource($completeSemanticProcess)) { fwrite(STDERR, "Unable to generate scanner-backed COMPLETE v5.0.1 report.\n"); exit(1); }
$completeSemanticOutput = stream_get_contents($completeSemanticPipes[1]);
$completeSemanticError = stream_get_contents($completeSemanticPipes[2]);
fclose($completeSemanticPipes[1]); fclose($completeSemanticPipes[2]);
$completeSemanticExitCode = proc_close($completeSemanticProcess);
$completeSemanticReport = json_decode($completeSemanticOutput, flags: JSON_THROW_ON_ERROR);
$completeSemanticResult = $validator->validate($completeSemanticReport, $semanticSchema);
$invalidCompleteSemanticReport = json_decode(json_encode($completeSemanticReport, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR);
$invalidCompleteSemanticReport->analysis->status = 'PARTIAL';
$invalidCompleteSemanticResult = $validator->validate($invalidCompleteSemanticReport, $semanticSchema);
$examplePath = $root . '/docs/examples/report-v5-semantic.json';
$exampleContent = file_get_contents($examplePath);
if (!is_string($exampleContent) || preg_match('//u', $exampleContent) !== 1) {
    fwrite(STDERR, "The committed v5 report example is not valid UTF-8.\n");
    exit(1);
}
$exampleReport = json_decode($exampleContent, flags: JSON_THROW_ON_ERROR);
$exampleResult = $validator->validate($exampleReport, $historicalSemanticSchema);
$activeSemanticExamplePath = $root . '/docs/examples/report-v5.0.1-semantic.json';
$activeSemanticExampleContent = file_get_contents($activeSemanticExamplePath);
$activeSemanticExample = json_decode($activeSemanticExampleContent, flags: JSON_THROW_ON_ERROR);
$activeSemanticExampleResult = $validator->validate($activeSemanticExample, $semanticSchema);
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
if ($cliExitCode !== 0 || $cliError !== '' || $cliOutput !== $activeSemanticExampleContent) {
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
$emptyQaProcess = proc_open([PHP_BINARY, $root . '/bin/extension-lens', 'analyze', $emptyTarget, '--qa=static'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $emptyQaPipes, $root);
if (!is_resource($emptyQaProcess)) { fwrite(STDERR, "Unable to generate NOT_ANALYZED v7.0.1 report.\n"); exit(1); }
$emptyQaOutput = stream_get_contents($emptyQaPipes[1]);
$emptyQaError = stream_get_contents($emptyQaPipes[2]);
fclose($emptyQaPipes[1]); fclose($emptyQaPipes[2]);
$emptyQaExitCode = proc_close($emptyQaProcess);
$emptyQaReport = json_decode($emptyQaOutput, flags: JSON_THROW_ON_ERROR);
$emptyQaResult = $validator->validate($emptyQaReport, $qaSchema);
rmdir($emptyTarget);
$aiSchema = json_decode(file_get_contents($root . '/docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);
$aiExamplePath = $root . '/docs/examples/report-v6-ai-mocked.json';
$aiExampleContent = file_get_contents($aiExamplePath);
if (!is_string($aiExampleContent) || preg_match('//u', $aiExampleContent) !== 1) {
    fwrite(STDERR, "The committed v6 mocked AI report example is not valid UTF-8.\n");
    exit(1);
}
$aiExample = json_decode($aiExampleContent, flags: JSON_THROW_ON_ERROR);
$aiExampleResult = $validator->validate($aiExample, $aiSchema);

$qaProcess = proc_open([PHP_BINARY, $root . '/bin/extension-lens', 'analyze', 'fixtures/shopware/SyntheticIntegration', '--qa=static'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $qaPipes, $root);
if (!is_resource($qaProcess)) {
    fwrite(STDERR, "Unable to generate v7 QA report.\n");
    exit(1);
}
$qaOutput = stream_get_contents($qaPipes[1]);
$qaError = stream_get_contents($qaPipes[2]);
fclose($qaPipes[1]);
fclose($qaPipes[2]);
$qaExitCode = proc_close($qaProcess);
if ($qaExitCode !== 0 || $qaError !== '') {
    fwrite(STDERR, "The v7 QA CLI report could not be generated.\n");
    exit(1);
}
$qaReport = json_decode($qaOutput, flags: JSON_THROW_ON_ERROR);
$qaResult = $validator->validate($qaReport, $qaSchema);
$semanticQaProcess = proc_open([PHP_BINARY, $root . '/bin/extension-lens', 'analyze', 'fixtures/shopware/SyntheticIntegration', '--semantic=static', '--qa=static'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $semanticQaPipes, $root);
if (!is_resource($semanticQaProcess)) { fwrite(STDERR, "Unable to generate v7.0.1 report with v5.0.1 upstream.\n"); exit(1); }
$semanticQaOutput = stream_get_contents($semanticQaPipes[1]);
$semanticQaError = stream_get_contents($semanticQaPipes[2]);
fclose($semanticQaPipes[1]); fclose($semanticQaPipes[2]);
$semanticQaExitCode = proc_close($semanticQaProcess);
$semanticQaReport = json_decode($semanticQaOutput, flags: JSON_THROW_ON_ERROR);
$semanticQaResult = $validator->validate($semanticQaReport, $qaSchema);
$qaExampleContent = file_get_contents($root . '/docs/examples/report-v7.0.1-qa-static.json');
$qaExample = json_decode($qaExampleContent, flags: JSON_THROW_ON_ERROR);
$qaExampleResult = $validator->validate($qaExample, $qaSchema);
$mockQaExampleContent = file_get_contents($root . '/docs/examples/report-v7.0.1-qa-ai-mocked.json');
$mockQaExample = json_decode($mockQaExampleContent, flags: JSON_THROW_ON_ERROR);
$mockQaExampleResult = $validator->validate($mockQaExample, $qaSchema);
if ($qaExampleContent !== $qaOutput) {
    fwrite(STDERR, "The committed v7 QA JSON example differs from fresh CLI output.\n");
    exit(1);
}
$mockProcess = proc_open([PHP_BINARY, $root . '/tools/generate-mocked-ai-example.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $mockPipes, $root);
if (!is_resource($mockProcess)) {
    fwrite(STDERR, "Unable to generate deterministic mocked AI example.\n");
    exit(1);
}
$mockOutput = stream_get_contents($mockPipes[1]);
$mockError = stream_get_contents($mockPipes[2]);
fclose($mockPipes[1]);
fclose($mockPipes[2]);
$mockExitCode = proc_close($mockProcess);
$mockQaProcess = proc_open([PHP_BINARY, $root . '/tools/generate-mocked-qa-json-example.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $mockQaPipes, $root);
if (!is_resource($mockQaProcess)) { fwrite(STDERR, "Unable to generate deterministic mocked v7 QA example.\n"); exit(1); }
$mockQaOutput = stream_get_contents($mockQaPipes[1]);
$mockQaError = stream_get_contents($mockQaPipes[2]);
fclose($mockQaPipes[1]); fclose($mockQaPipes[2]);
$mockQaExitCode = proc_close($mockQaProcess);
if ($mockQaExitCode !== 0 || $mockQaError !== '' || $mockQaOutput !== $mockQaExampleContent) {
    fwrite(STDERR, "The committed mocked v7.0.1 report differs from fresh fake-provider output.\n");
    exit(1);
}
if ($mockExitCode !== 0 || $mockError !== '' || $mockOutput !== $aiExampleContent) {
    fwrite(STDERR, "The committed v6 mocked AI example does not match deterministic fake-provider output.\n");
    exit(1);
}

if (!$legacyResult->isValid() || !$result->isValid() || !$platformResult->isValid() || !$advancedResult->isValid() || !$semanticResult->isValid() || !$completeSemanticResult->isValid() || $completeSemanticExitCode !== 0 || $completeSemanticError !== '' || $completeSemanticReport->analysis->status !== 'COMPLETE' || $completeSemanticReport->semantic->coverage->status !== 'COMPLETE' || $completeSemanticReport->unresolved !== [] || $invalidCompleteSemanticResult->isValid() || !$exampleResult->isValid() || !$activeSemanticExampleResult->isValid() || !$emptySemanticResult->isValid() || !$emptyQaResult->isValid() || $emptyQaExitCode !== 3 || $emptyQaError !== '' || !$aiExampleResult->isValid() || !$qaResult->isValid() || !$semanticQaResult->isValid() || $semanticQaExitCode !== 0 || $semanticQaError !== '' || !$qaExampleResult->isValid() || !$mockQaExampleResult->isValid()) {
    fwrite(STDERR, "A generated report does not satisfy its Draft 2020-12 schema.\n");
    exit(1);
}

fwrite(STDOUT, "Active report schemas 1.0.0–7.0.1, COMPLETE/PARTIAL/NOT_ANALYZED status paths, v4/v5.0.1/v6 QA upstreams, and committed examples validate against Draft 2020-12.\n");
