<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Report;

use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Report;
use PHPUnit\Framework\TestCase;

final class JsonReportRendererTest extends TestCase
{
    public function testRendersVersionedReportAndExplicitUnanalyzedStatus(): void
    {
        $json = (new JsonReportRenderer())->render(new Report('/tmp/example-extension'));
        $report = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('1.0.0', $report['schema_version']);
        self::assertSame('/tmp/example-extension', $report['target']);
        self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
        self::assertSame([], $report['evidence']);
    }
}
