<?php

declare(strict_types=1);

use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Report;
use Opis\JsonSchema\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

$schemaPath = dirname(__DIR__) . '/docs/schemas/report-v1.schema.json';
$schema = json_decode(file_get_contents($schemaPath), flags: JSON_THROW_ON_ERROR);
$report = json_decode((new JsonReportRenderer())->render(new Report('schema-validation-fixture')), flags: JSON_THROW_ON_ERROR);
$result = (new Validator())->validate($report, $schema);

if (!$result->isValid() || $report->evidence !== []) {
    fwrite(STDERR, "The NOT_ANALYZED report does not satisfy the report schema.\n");
    exit(1);
}

fwrite(STDOUT, "NOT_ANALYZED report validates against Draft 2020-12 schema.\n");
