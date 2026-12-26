<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Report;

use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Report;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

final class ReportSchemaTest extends TestCase
{
    public function testNotAnalyzedReportValidatesAgainstDraft202012SchemaWithoutEvidence(): void
    {
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v1.schema.json'), flags: JSON_THROW_ON_ERROR);
        $report = json_decode((new JsonReportRenderer())->render(new Report('fixture-target')), flags: JSON_THROW_ON_ERROR);

        self::assertSame([], $report->evidence);
        self::assertTrue((new Validator())->validate($report, $schema)->isValid());
    }

    public function testSchemaRejectsEvidenceForNotAnalyzedReport(): void
    {
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v1.schema.json'), flags: JSON_THROW_ON_ERROR);
        $report = json_decode((new JsonReportRenderer())->render(new Report('fixture-target')), flags: JSON_THROW_ON_ERROR);
        $report->evidence = [(object) ['claim' => 'unverified']];

        self::assertFalse((new Validator())->validate($report, $schema)->isValid());
    }

    public function testSchemaRejectsAnUnrecognizedContractVersion(): void
    {
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v1.schema.json'), flags: JSON_THROW_ON_ERROR);
        $report = json_decode((new JsonReportRenderer())->render(new Report('fixture-target')), flags: JSON_THROW_ON_ERROR);
        $report->schema_version = '2.0.0';

        self::assertFalse((new Validator())->validate($report, $schema)->isValid());
    }
}
