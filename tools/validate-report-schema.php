<?php

declare(strict_types=1);

use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Report;
use ExtensionLens\Report\SourceReport;
use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use Opis\JsonSchema\Validator;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Source\SourceScanner;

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

if (!$legacyResult->isValid() || !$result->isValid()) {
    fwrite(STDERR, "A generated report does not satisfy its Draft 2020-12 schema.\n");
    exit(1);
}

fwrite(STDOUT, "Report schemas 1.0.0 and 2.0.0 validate against Draft 2020-12.\n");
