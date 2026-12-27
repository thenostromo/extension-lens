<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Report;

use ExtensionLens\Report\Presentation\MarkdownReportRenderer;
use PHPUnit\Framework\TestCase;

final class MarkdownReportRendererTest extends TestCase
{
    public function testUntrustedContentCannotAddMarkdownStructureOrControlCharacters(): void
    {
        $report = $this->report();
        $report['target'] = "<script>alert(1)</script> [click](https://bad.invalid) ![image](https://bad.invalid)\x1B[31m";
        $report['platform']['configuration'] = [[
            'name' => 'password', 'type' => 'password', 'labels' => [], 'has_default' => true,
            'default_value' => 'synthetic-secret-value',
        ]];
        $report['platform']['services'] = [[
            'id' => 'fixture.service', 'kind' => 'SERVICE', 'arguments' => ['synthetic-service-secret'],
            'tags' => [],
        ]];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringNotContainsString('<script>', $markdown);
        self::assertStringNotContainsString("\x1B", $markdown);
        self::assertStringNotContainsString('](https://bad.invalid)', $markdown);
        self::assertStringNotContainsString('synthetic-secret-value', $markdown);
        self::assertStringNotContainsString('synthetic-service-secret', $markdown);
        self::assertStringContainsString('&lt;script&gt;', $markdown);
    }

    public function testPresentationLimitReportsOmittedRecordCountAndIsDeterministic(): void
    {
        $report = $this->report();
        $report['schema_version'] = '5.0.0';
        $report['semantic'] = [
            'capabilities' => array_map(static fn (int $number): array => [
                'id' => 'cap-' . $number,
                'category' => 'TEST',
                'title' => 'Test ' . $number,
                'description' => 'Fixture description',
                'supporting_fact_ids' => [],
                'limitations' => [],
            ], range(1, 101)),
            'relationships' => [],
        ];
        $renderer = new MarkdownReportRenderer();
        $first = $renderer->renderReport($report);
        self::assertSame($first, $renderer->renderReport($report));
        self::assertStringContainsString('1 additional record omitted by the presentation limit.', $first);
        self::assertStringNotContainsString('Test 101', $first);
    }

    public function testRendererRejectsUnsupportedContract(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new MarkdownReportRenderer())->renderReport(['schema_version' => '6.0.0']);
    }

    /** @return array<string, mixed> */
    private function report(): array
    {
        return [
            'schema_version' => '4.0.0',
            'target' => 'fixture',
            'analysis' => ['status' => 'PARTIAL', 'stage' => 'SHOPWARE_INTEGRATION_ANALYSIS', 'message' => 'Some input was unsupported.'],
            'coverage' => ['indexed_files' => 1, 'parsed_php_files' => 1],
            'source_index' => ['files' => []],
            'platform' => ['selection' => 'auto', 'detection' => ['status' => 'INCOMPLETE'], 'plugin_metadata' => []],
            'facts' => [],
            'evidence' => [],
            'unresolved' => [],
        ];
    }
}
