<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Report;

use ExtensionLens\Report\Presentation\MarkdownReportRenderer;
use PHPUnit\Framework\TestCase;

final class MarkdownReportRendererTest extends TestCase
{
    public function testOrdinaryPunctuationAndPhpNamespacesRemainReadable(): void
    {
        $report = $this->report();
        $report['platform']['plugin_metadata'] = [
            'declared_version' => '5.5.0', 'plugin_class' => 'Werkl\\OpenBlogware\\WerklOpenBlogware',
            'compatibility' => ['shopware/core' => '~6.7.0'],
        ];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('**Declared version:** 5.5.0', $markdown);
        self::assertStringContainsString('**Plugin class:** `Werkl\\OpenBlogware\\WerklOpenBlogware`', $markdown);
        self::assertStringContainsString('**Declared compatibility:** `shopware/core: ~6.7.0`', $markdown);
        self::assertStringNotContainsString('5\\.5\\.0', $markdown);
        self::assertStringNotContainsString('\\~6', $markdown);
    }

    public function testEmptySubscriberMappingAndInternalLabelsAreReadable(): void
    {
        $report = $this->report();
        $report['platform']['subscribers'] = [['class' => 'Fixture\\Subscriber', 'subscriptions' => []]];
        $report['schema_version'] = '5.0.1';
        $report['semantic'] = [
            'coverage' => ['status' => 'COMPLETE'],
            'capabilities' => [[
                'id' => 'cap-dal', 'category' => 'DAL_INTEGRATION', 'title' => 'Data integration',
                'description' => 'A supported declaration.', 'supporting_fact_ids' => [], 'limitations' => ['This is incomplete at runtime.'],
            ]],
            'relationships' => [],
        ];
        $report['unresolved'] = [['kind' => 'UNRESOLVED_DECLARATION', 'explanation' => 'A dynamic mapping.', 'path' => 'src/Subscriber.php']];

        $markdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('has no event mapping that could be statically resolved.', $markdown);
        self::assertStringNotContainsString('declares .', $markdown);
        self::assertStringContainsString('Data abstraction layer integration', $markdown);
        self::assertStringContainsString('Unresolved declaration', $markdown);
        self::assertStringContainsString('Limitations: This is incomplete at runtime.', $markdown);
        self::assertStringNotContainsString('runtime..', $markdown);
    }

    public function testSemanticNamespacesAreRenderedAsLiteralInlineCodeWithoutDuplicatedCategoryTitle(): void
    {
        $report = $this->report();
        $report['schema_version'] = '5.0.1';
        $report['semantic'] = [
            'coverage' => ['status' => 'COMPLETE'],
            'capabilities' => [[
                'id' => 'cap-http', 'category' => 'HTTP_ENTRY_POINT', 'title' => 'HTTP entry point',
                'description' => 'Route is declared on Werkl\\OpenBlogware\\Controller\\BlogController::detailAction.',
                'supporting_fact_ids' => [], 'limitations' => [],
            ]],
            'relationships' => [],
        ];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('**HTTP entry point** — Route is declared on `Werkl\\OpenBlogware\\Controller\\BlogController::detailAction`.', $markdown);
        self::assertStringNotContainsString('HTTP entry point: HTTP entry point', $markdown);
    }

    public function testContextAwareEscapingBlocksMarkdownHtmlAndControlInjection(): void
    {
        $report = $this->report();
        $report['target'] = "ordinary_value-name.v1 ~ test ~struck~ ~~gone~~ ~~prefix Werkl\\OpenBlogware suffix~~ ~prefix Werkl\\OpenBlogware suffix~ <img src=x> [click](https://bad.invalid) `tick`\n# heading\x1B";
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('ordinary_value-name.v1 ~ test', $markdown);
        self::assertStringContainsString('\\~struck\\~', $markdown);
        self::assertStringContainsString('\\~\\~gone\\~\\~', $markdown);
        self::assertStringContainsString('\\~\\~prefix `Werkl\\OpenBlogware` suffix\\~\\~', $markdown);
        self::assertStringContainsString('\\~prefix `Werkl\\OpenBlogware` suffix\\~', $markdown);
        self::assertStringContainsString('&lt;img src=x&gt;', $markdown);
        self::assertStringNotContainsString('](https://bad.invalid)', $markdown);
        self::assertStringNotContainsString('~~gone~~', $markdown);
        self::assertStringNotContainsString("\x1B", $markdown);
        self::assertStringNotContainsString("\n# heading", $markdown);
        self::assertSame(0, preg_match('/(?<!\\\\)(?<!~)~{1,2}\\S[^~\\n]*?\\S~{1,2}(?!~)/u', $markdown));
    }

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
        (new MarkdownReportRenderer())->renderReport(['schema_version' => '7.0.0']);
    }

    public function testV6RendersAllAiCategoriesUnknownsAndSeparateFactAndExcerptReferences(): void
    {
        $report = $this->aiReport();
        $report['analysis']['status'] = 'COMPLETE';
        $report['analysis']['upstream_status'] = 'COMPLETE';
        $report['ai']['status'] = 'COMPLETE';
        $report['ai']['context_coverage']['truncated'] = false;
        $report['ai']['context_coverage']['limitations'] = [];
        $report['ai']['limitations'] = [];
        $categories = ['PURPOSE', 'FUNCTIONAL_AREA', 'WORKFLOW', 'BUSINESS_CONDITION', 'COMPONENT_INTERACTION', 'DATA_READ_WRITE', 'EXTERNAL_INTEGRATION', 'CONFIGURATION_DEPENDENCY'];
        foreach ($categories as $category) {
            $report['ai']['observations'][] = [
                'id' => 'observation-' . strtolower($category), 'category' => $category,
                'title' => 'Observed ' . strtolower($category), 'description' => 'Synthetic description for ' . strtolower($category),
                'supporting_fact_ids' => ['fact-supported'], 'source_evidence_ids' => ['excerpt-supported'], 'limitations' => ['Static interpretation only.'],
            ];
        }
        $report['ai']['unknowns'] = [[
            'id' => 'unknown-synthetic', 'question' => 'Does the declared handler execute?', 'reason' => 'Runtime dispatch is unavailable.',
            'supporting_fact_ids' => ['fact-supported'], 'source_evidence_ids' => ['excerpt-supported'],
        ]];

        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        foreach (['Purpose', 'Functional areas', 'Workflows', 'Business conditions', 'Component interactions', 'Data reads and writes', 'External integrations', 'Configuration dependencies'] as $label) {
            self::assertStringContainsString('#### ' . $label, $markdown);
        }
        self::assertStringContainsString('AI interpretation status:** COMPLETE', $markdown);
        self::assertStringContainsString('Does the declared handler execute?', $markdown);
        self::assertStringContainsString('[F001]', $markdown);
        self::assertStringContainsString('[S001]', $markdown);
        self::assertStringContainsString('Fact `fact-supported`; evidence `evidence-supported`', $markdown);
        self::assertStringContainsString('Selected excerpt `excerpt-supported`; original evidence `evidence-supported` — `src/Handler.php`:24–29; original range 18–34; redacted=yes, truncated=yes, selected bytes=91.', $markdown);
        self::assertStringNotContainsString('private source body', $markdown);
    }

    public function testV6UpstreamSemanticSectionsMatchTheSameV5ReportInput(): void
    {
        $v5 = $this->aiReport();
        $v5['schema_version'] = '5.0.0';
        $v5['semantic'] = [
            'coverage' => ['status' => 'COMPLETE', 'capabilities' => 1, 'relationships' => 1, 'limit_reached' => false, 'limitations' => ['Fixture limitation.']],
            'capabilities' => [[
                'id' => 'cap-same-input', 'category' => 'HTTP_ENTRY_POINT', 'title' => 'Capability from same upstream input',
                'description' => 'Existing deterministic observation.', 'supporting_fact_ids' => ['fact-supported'], 'limitations' => [],
            ]],
            'relationships' => [[
                'id' => 'relationship-same-input', 'kind' => 'CONTROLLER_ROUTE', 'from' => 'Fixture\\Controller::show',
                'to' => 'fixture.route', 'description' => 'Existing deterministic relationship.', 'supporting_fact_ids' => ['fact-supported'], 'limitations' => [],
            ]],
        ];
        $v5Markdown = (new MarkdownReportRenderer())->renderReport($v5);
        $v6 = $v5;
        $v6['schema_version'] = '6.0.0';
        $v6['ai'] = $this->aiReport()['ai'];
        $v6Markdown = (new MarkdownReportRenderer())->renderReport($v6);

        self::assertSame($this->section($v5Markdown, '## Functional capabilities', '## Integration points'), $this->section($v6Markdown, '## Functional capabilities', '## Integration points'));
        self::assertSame($this->section($v5Markdown, '## Component relationships', '## Unresolved declarations'), $this->section($v6Markdown, '## Component relationships', '## Unresolved declarations'));
    }

    public function testUpstreamSemanticSectionsRemainForEveryAiStatus(): void
    {
        foreach (['COMPLETE', 'PARTIAL', 'FAILED', 'PREVIEW', 'NOT_ANALYZED'] as $status) {
            $report = $this->aiReport();
            $report['semantic']['capabilities'] = [[
                'id' => 'cap-status', 'category' => 'CLI_COMMAND', 'title' => 'Preserved upstream capability',
                'description' => 'Deterministic finding remains present.', 'supporting_fact_ids' => ['fact-supported'], 'limitations' => [],
            ]];
            $report['semantic']['relationships'] = [[
                'id' => 'rel-status', 'kind' => 'COMMAND_METHOD', 'from' => 'Fixture\\Command::execute',
                'to' => 'command:fixture:run', 'description' => 'Deterministic link remains present.', 'supporting_fact_ids' => ['fact-supported'], 'limitations' => [],
            ]];
            $report['ai']['status'] = $status;
            $report['analysis']['upstream_status'] = 'COMPLETE';
            $report['analysis']['status'] = in_array($status, ['FAILED', 'NOT_ANALYZED'], true) ? 'PARTIAL' : 'COMPLETE';
            if (in_array($status, ['PREVIEW', 'NOT_ANALYZED'], true)) {
                $report['ai']['transmission'] = ['authorized' => false, 'attempted' => false];
            }
            if (in_array($status, ['FAILED', 'PREVIEW', 'NOT_ANALYZED'], true)) {
                $report['ai']['observations'] = [];
                $report['ai']['unknowns'] = [];
            }
            $markdown = (new MarkdownReportRenderer())->renderReport($report);

            self::assertStringContainsString('Preserved upstream capability', $markdown, $status);
            self::assertStringContainsString('Command method', $markdown, $status);
        }
    }

    public function testMalformedAiEvidenceReferencesAreOmittedWithoutDanglingShortRefs(): void
    {
        $report = $this->aiReport();
        $report['ai']['observations'] = [[
            'id' => 'observation-invalid', 'category' => 'WORKFLOW', 'title' => 'Safe title', 'description' => 'Safe description',
            'supporting_fact_ids' => ['fact-missing'], 'source_evidence_ids' => ['excerpt-missing'], 'limitations' => [],
        ]];

        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringNotContainsString('[F001]', $markdown);
        self::assertStringNotContainsString('[S001]', $markdown);
        self::assertStringContainsString('2 invalid or unavailable AI evidence references were omitted.', $markdown);
    }

    public function testExistingDirectFactOutsideSelectedAiContextCannotBeCited(): void
    {
        $report = $this->aiReport();
        $report['ai']['context_coverage']['selected_fact_ids'] = [];
        $report['ai']['observations'] = [[
            'id' => 'observation-unsupplied-fact', 'category' => 'WORKFLOW', 'title' => 'Do not cite this fact',
            'description' => 'This direct fact exists in the full report but was not supplied to the provider.',
            'supporting_fact_ids' => ['fact-supported'], 'source_evidence_ids' => [], 'limitations' => [],
        ]];

        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringNotContainsString('Do not cite this fact', $markdown);
        self::assertStringNotContainsString('[F001]', $markdown);
        self::assertStringContainsString('1 AI observation(s) omitted because all supporting references were absent or unavailable.', $markdown);
        self::assertStringContainsString('1 invalid or unavailable AI evidence references were omitted.', $markdown);
    }

    public function testExcerptPathUsesRelativeComponentsAndRequiresExactEvidenceMapping(): void
    {
        $report = $this->aiReport();
        $report['evidence'][0]['path'] = 'src/with..dots/Handler.php';
        $report['ai']['context_coverage']['selected_files'][0]['path'] = 'src/with..dots/Handler.php';
        $report['ai']['observations'] = [[
            'id' => 'observation-dotted-path', 'category' => 'WORKFLOW', 'title' => 'Dotted filename is valid',
            'description' => 'Consecutive dots inside a path component are not traversal.',
            'supporting_fact_ids' => [], 'source_evidence_ids' => ['excerpt-supported'], 'limitations' => [],
        ]];
        $validMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('[S001]', $validMarkdown);
        self::assertStringContainsString('`src/with..dots/Handler.php`:24–29', $validMarkdown);

        $report['ai']['context_coverage']['selected_files'][0]['path'] = 'src/other/Handler.php';
        $mismatchedMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringNotContainsString('[S001]', $mismatchedMarkdown);

        $report['ai']['context_coverage']['selected_files'][0]['path'] = 'src/../Handler.php';
        $report['evidence'][0]['path'] = 'src/../Handler.php';
        $traversalMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringNotContainsString('[S001]', $traversalMarkdown);
        self::assertStringContainsString('AI observation(s) omitted because all supporting references were absent or unavailable.', $traversalMarkdown);

        $report['evidence'][0]['path'] = '/absolute/Handler.php';
        $report['ai']['context_coverage']['selected_files'][0]['path'] = 'src/Handler.php';
        $absoluteMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringNotContainsString('[S001]', $absoluteMarkdown);
    }

    public function testIncompleteAutoDetectionStillRendersAvailablePlatformRecords(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'auto';
        $report['platform']['detection'] = ['status' => 'INCOMPLETE', 'indicators' => [], 'coverage_complete' => false];
        $report['facts'] = [['id' => 'route-fact', 'evidence_id' => 'route-evidence']];
        $report['evidence'] = [['id' => 'route-evidence', 'path' => 'src/Controller.php', 'start_line' => 12, 'end_line' => 18]];
        $report['platform']['routes'] = [[
            'controller' => 'Fixture\\Controller', 'method' => 'show', 'name' => 'fixture.available', 'path' => '/available',
            'methods' => ['GET'], 'scope' => [], 'fact_id' => 'route-fact',
        ]];

        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('records below are available static findings, and empty areas do not establish absence', $markdown);
        self::assertStringContainsString('Route declaration `fixture.available` at `/available` (GET)', $markdown);
        self::assertStringContainsString('incomplete platform detection does not establish absence', $markdown);
    }

    public function testAiTextIsEscapedAndFailedOrNotAnalyzedStatusesDoNotAppearCompleted(): void
    {
        $report = $this->aiReport();
        $report['analysis']['status'] = 'PARTIAL';
        $report['analysis']['upstream_status'] = 'COMPLETE';
        $report['ai']['status'] = 'FAILED';
        $report['ai']['error_code'] = 'SAFE_FAILURE';
        $report['ai']['observations'] = [];
        $report['ai']['unknowns'] = [];
        $report['ai']['transmission'] = ['authorized' => true, 'attempted' => true];
        $failedMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('AI interpretation status:** FAILED', $failedMarkdown);
        self::assertStringContainsString('Upstream analysis status:** COMPLETE', $failedMarkdown);
        self::assertStringContainsString('AI error code:** SAFE_FAILURE', $failedMarkdown);
        self::assertStringNotContainsString('completed without validated observations', $failedMarkdown);

        $report = $this->aiReport();
        $report['ai']['observations'] = [[
            'id' => 'observation-hostile', 'category' => 'PURPOSE', 'title' => '# Heading <img src=x> [link](https://bad.invalid)',
            'description' => "**bold** <script>\x1B[31mtext\x1B[0m", 'supporting_fact_ids' => ['fact-supported'], 'source_evidence_ids' => [],
            'limitations' => ['![image](https://bad.invalid)'],
        ]];
        $safe = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringNotContainsString('<img', $safe);
        self::assertStringNotContainsString('<script>', $safe);
        self::assertStringNotContainsString("\x1B", $safe);
        self::assertStringNotContainsString('](https://bad.invalid)', $safe);
        self::assertStringContainsString('# Heading', $safe);

        $report = $this->aiReport();
        $report['analysis']['status'] = 'NOT_ANALYZED';
        $report['analysis']['upstream_status'] = 'NOT_ANALYZED';
        $report['ai']['status'] = 'NOT_ANALYZED';
        $report['ai']['observations'] = [];
        $notAnalyzed = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('AI interpretation was unavailable and did not complete with zero observations.', $notAnalyzed);
        self::assertStringNotContainsString('AI interpretation completed without validated observations.', $notAnalyzed);
    }

    public function testExcerptReferenceLimitIsExplicitAndNeverCreatesDanglingCitation(): void
    {
        $report = $this->aiReport();
        $report['ai']['context_coverage']['selected_files'] = [];
        $report['ai']['observations'] = [];
        $report['evidence'] = [];
        for ($number = 1; $number <= 51; $number++) {
            $excerptId = 'excerpt-' . str_pad((string) $number, 40, 'a', STR_PAD_LEFT);
            $evidenceId = 'evidence-' . $number;
            $report['evidence'][] = ['id' => $evidenceId, 'path' => 'src/Example.php', 'start_line' => 1, 'end_line' => 4];
            $report['ai']['context_coverage']['selected_files'][] = [
                'excerpt_id' => $excerptId, 'original_evidence_id' => $evidenceId, 'path' => 'src/Example.php',
                'original_start_line' => 1, 'original_end_line' => 4, 'selected_start_line' => 2, 'selected_end_line' => 3,
                'redacted' => false, 'truncated' => false, 'bytes' => 12,
            ];
            $report['ai']['observations'][] = [
                'id' => 'record-' . $number, 'category' => 'WORKFLOW', 'title' => 'Record ' . $number, 'description' => 'A selected source reference.',
                'supporting_fact_ids' => [], 'source_evidence_ids' => [$excerptId], 'limitations' => [],
            ];
        }

        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('[S050]', $markdown);
        self::assertStringNotContainsString('[S051]', $markdown);
        self::assertStringContainsString('1 selected source references omitted by the presentation limit', $markdown);
    }

    /** @return array<string, mixed> */
    private function aiReport(): array
    {
        return [
            'schema_version' => '6.0.0', 'target' => 'synthetic fixture',
            'analysis' => ['status' => 'PARTIAL', 'upstream_status' => 'COMPLETE', 'stage' => 'AI_SEMANTIC_ANALYSIS', 'message' => 'Synthetic report.'],
            'coverage' => ['indexed_files' => 1, 'parsed_php_files' => 1], 'source_index' => ['files' => []],
            'platform' => ['selection' => 'shopware', 'detection' => ['status' => 'CONFIRMED', 'indicators' => []], 'plugin_metadata' => []],
            'facts' => [['id' => 'fact-supported', 'evidence_id' => 'evidence-supported']],
            'evidence' => [['id' => 'evidence-supported', 'path' => 'src/Handler.php', 'start_line' => 18, 'end_line' => 34]],
            'unresolved' => [], 'semantic' => ['capabilities' => [], 'relationships' => [], 'coverage' => ['status' => 'COMPLETE']],
            'ai' => [
                'status' => 'PARTIAL', 'provider' => 'mocked', 'model' => 'fixture-v1',
                'context_coverage' => [
                    'mode' => 'selected-source', 'context_bytes' => 256, 'context_sha256' => str_repeat('a', 64), 'truncated' => true,
                    'selected_files' => [[
                        'excerpt_id' => 'excerpt-supported', 'original_evidence_id' => 'evidence-supported', 'path' => 'src/Handler.php',
                        'original_start_line' => 18, 'original_end_line' => 34, 'selected_start_line' => 24, 'selected_end_line' => 29,
                        'redacted' => true, 'truncated' => true, 'bytes' => 91,
                    ]],
                    'selected_fact_ids' => ['fact-supported'], 'fact_count' => 1, 'evidence_count' => 1,
                    'limitations' => ['Some context was truncated.'],
                ],
                'preview_context' => null, 'observations' => [], 'unknowns' => [], 'limitations' => ['Static interpretation only.'],
                'error_code' => null, 'transmission' => ['authorized' => true, 'attempted' => true],
            ],
        ];
    }

    private function section(string $markdown, string $start, string $end): string
    {
        $startPosition = strpos($markdown, $start);
        if ($startPosition === false) {
            self::fail('Markdown section start was not found: ' . $start);
        }
        $endPosition = strpos($markdown, $end, $startPosition === false ? 0 : $startPosition + strlen($start));
        if ($endPosition === false) {
            self::fail('Markdown section end was not found: ' . $end);
        }

        return substr($markdown, $startPosition, $endPosition - $startPosition);
    }

    public function testStdClassMapsRenderMetadataLabelsAndConfigurationFieldLabels(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'shopware';
        $report['platform']['plugin_metadata'] = (object) [
            'package_name' => 'example/package',
            'compatibility' => (object) ['shopware/core' => '^6.6 || ^6.7'],
            'dependencies' => (object) ['shopware/core' => '^6.6 || ^6.7'],
            'labels' => (object) ['en-GB' => 'Example extension'],
            'fact_ids' => (object) ['dependency:shopware/core' => 'fact-metadata'],
        ];
        $report['platform']['detection'] = (object) [
            'status' => 'CONFIRMED', 'indicators' => ['SHOPWARE_CORE_DEPENDENCY'],
            'fact_ids' => (object) ['SHOPWARE_CORE_DEPENDENCY' => 'fact-detection'], 'coverage_complete' => true,
        ];
        $report['platform']['configuration'] = [[
            'name' => 'enabled', 'type' => 'bool', 'labels' => (object) ['en-GB' => 'Enabled label'],
            'has_default' => true, 'fact_id' => 'fact-config', 'default_value' => 'hidden-synthetic-default',
        ]];
        $report['facts'] = [
            ['id' => 'fact-metadata', 'evidence_id' => 'evidence-metadata'],
            ['id' => 'fact-detection', 'evidence_id' => 'evidence-detection'],
            ['id' => 'fact-config', 'evidence_id' => 'evidence-config'],
        ];
        $report['evidence'] = [
            ['id' => 'evidence-metadata', 'path' => 'composer.json', 'start_line' => 4, 'end_line' => 4],
            ['id' => 'evidence-detection', 'path' => 'composer.json', 'start_line' => 4, 'end_line' => 4],
            ['id' => 'evidence-config', 'path' => 'Resources/config/config.xml', 'start_line' => 8, 'end_line' => 10],
        ];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('Declared compatibility:', $markdown);
        self::assertStringContainsString('`shopware/core: ^6.6 || ^6.7`', $markdown);
        self::assertStringContainsString('Example extension', $markdown);
        self::assertStringContainsString('Enabled label', $markdown);
        self::assertStringNotContainsString('hidden-synthetic-default', $markdown);
        self::assertStringContainsString('Fact `fact-metadata`; evidence `evidence-metadata` — `composer.json`:4.', $markdown);
    }

    public function testNullHandlerRouteIsNeutralUnlessPhpRouteAttributeEvidenceConfirmsClassDefaults(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'shopware';
        $report['facts'] = [
            ['id' => 'fact-xml-route', 'kind' => 'ROUTE_DECLARATION', 'evidence_id' => 'evidence-xml'],
        ];
        $report['evidence'] = [['id' => 'evidence-xml', 'path' => 'src/Resources/config/routes.xml', 'start_line' => 7, 'end_line' => 9]];
        $report['platform']['routes'] = [[
            'controller' => null, 'method' => null, 'name' => 'xml.route', 'path' => '/xml/path', 'methods' => ['POST'],
            'scope' => ['store-api'], 'fact_id' => 'fact-xml-route',
        ]];
        $xmlMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('Route declaration `xml.route` at `/xml/path` (POST) handler unresolved', $xmlMarkdown);
        self::assertStringNotContainsString('Class-level route defaults', $xmlMarkdown);

        $report['facts'][] = ['id' => 'fact-attribute', 'kind' => 'ATTRIBUTE', 'name' => 'Symfony\\Component\\Routing\\Attribute\\Route', 'evidence_id' => 'evidence-attribute', 'details' => ['owner_kind' => 'CLASS', 'owner' => 'Fixture\\Controller']];
        $report['evidence'][] = ['id' => 'evidence-attribute', 'path' => 'src/Controller.php', 'start_line' => 3, 'end_line' => 3];
        $report['facts'][0]['evidence_id'] = 'evidence-class-route';
        $report['evidence'][] = ['id' => 'evidence-class-route', 'path' => 'src/Controller.php', 'start_line' => 3, 'end_line' => 3];
        $classMarkdown = (new MarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('Class-level route declaration on `Fixture\\Controller` named `xml.route` with path `/xml/path`, HTTP methods POST, scope store-api', $classMarkdown);
        self::assertStringContainsString('class-level route declarations are not standalone endpoints', $classMarkdown);
    }

    public function testClassRouteOwnershipRequiresMatchingAttributeOwnerAndEvidence(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'shopware';
        $report['facts'] = [
            ['id' => 'fact-route', 'kind' => 'ROUTE_DECLARATION', 'evidence_id' => 'evidence-route'],
            ['id' => 'fact-attribute', 'kind' => 'ATTRIBUTE', 'name' => 'Symfony\\Component\\Routing\\Attribute\\Route', 'evidence_id' => 'evidence-attribute', 'details' => ['owner_kind' => 'CLASS', 'owner' => 'Fixture\\OtherController']],
        ];
        $report['evidence'] = [
            ['id' => 'evidence-route', 'path' => 'src/Controller.php', 'start_line' => 3, 'end_line' => 3],
            ['id' => 'evidence-attribute', 'path' => 'src/Controller.php', 'start_line' => 3, 'end_line' => 3],
        ];
        $report['platform']['routes'] = [[
            'controller' => 'Fixture\\Controller', 'method' => null, 'name' => 'fixture.class', 'path' => '/fixture',
            'methods' => ['GET'], 'scope' => ['store-api'], 'fact_id' => 'fact-route',
        ]];

        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('Route declaration `fixture.class` at `/fixture` (GET) handler unresolved', $markdown);
        self::assertStringNotContainsString('Class-level route declaration', $markdown);
    }

    public function testDalRepositoryOperationsAndServiceAttributesRemainDistinct(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'shopware';
        $report['facts'] = [
            ['id' => 'fact-service', 'evidence_id' => 'evidence-service'],
            ['id' => 'fact-operation', 'evidence_id' => 'evidence-operation'],
            ['id' => 'fact-field', 'evidence_id' => 'evidence-field'],
        ];
        $report['evidence'] = [
            ['id' => 'evidence-service', 'path' => 'services.php', 'start_line' => 4, 'end_line' => 9],
            ['id' => 'evidence-operation', 'path' => 'src/Repository.php', 'start_line' => 22, 'end_line' => 22],
            ['id' => 'evidence-field', 'path' => 'src/Definition.php', 'start_line' => 16, 'end_line' => 16],
        ];
        $report['platform']['services'] = [[
            'kind' => 'SERVICE', 'id' => 'fixture.decorator', 'class' => 'Fixture\\Decorator', 'abstract' => null,
            'autowire' => false, 'autoconfigure' => true, 'decorates' => 'fixture.base', 'decoration_priority' => 25,
            'source_format' => 'PHP', 'tags' => [], 'fact_id' => 'fact-service',
        ]];
        $report['platform']['dal'] = [
            ['kind' => 'ENTITY_DEFINITION', 'class' => 'Fixture\\Definition', 'entity_name' => 'fixture_item',
                'fields' => [['storage_name' => 'stored_identifier', 'property_name' => 'publicId', 'type' => 'StringField', 'fact_id' => 'fact-field']],
                'fact_id' => 'fact-field'],
            ['kind' => 'REPOSITORY_OPERATION', 'class' => 'Fixture\\Controller', 'method' => 'show', 'operation' => 'search', 'fact_id' => 'fact-operation'],
        ];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('storage `stored_identifier`, property `publicId`', $markdown);
        self::assertStringContainsString('DAL repository operation `search` declared by `Fixture\\Controller::show`', $markdown);
        self::assertStringContainsString('abstract=unknown, autowire=no, autoconfigure=yes', $markdown);
        self::assertStringContainsString('decoration priority 25', $markdown);
        self::assertStringContainsString('source format PHP', $markdown);
    }

    public function testAutoSkippedPlatformAndUnanalyzedSemanticCoverageAreNotPresentedAsEmptyFindings(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'auto';
        $report['platform']['detection'] = ['status' => 'ABSENT', 'indicators' => [], 'coverage_complete' => true];
        $report['analysis']['status'] = 'COMPLETE';
        $report['schema_version'] = '5.0.0';
        $report['semantic'] = ['coverage' => ['status' => 'NOT_ANALYZED', 'capabilities' => 0, 'relationships' => 0, 'limit_reached' => false, 'limitations' => []], 'capabilities' => [], 'relationships' => []];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('Auto detection found no Shopware indicators; platform analysis was skipped', $markdown);
        self::assertStringContainsString('Shopware-specific integration points were not analyzed because auto detection skipped', $markdown);
        self::assertStringContainsString('Semantic capability analysis was not performed for this report.', $markdown);
        self::assertStringContainsString('no relationship absence is implied', $markdown);
        self::assertStringNotContainsString('No supported findings were reported in this analyzed area.', $markdown);
    }

    public function testIncompleteAutoDetectionDoesNotClaimPlatformAnalysisWasSkipped(): void
    {
        $report = $this->report();
        $report['platform']['selection'] = 'auto';
        $report['platform']['detection'] = ['status' => 'INCOMPLETE', 'indicators' => [], 'coverage_complete' => true];
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('Auto detection was incomplete; platform analysis availability is uncertain', $markdown);
        self::assertStringContainsString('coverage is uncertain because auto detection was incomplete', $markdown);
        self::assertStringNotContainsString('Shopware-specific integration points were not analyzed because auto detection skipped', $markdown);
    }

    public function testCommonMarkFormattingAndAutolinkInputsStayLiteral(): void
    {
        $report = $this->report();
        $report['target'] = "# heading\n<script>&lt;img src=x> https://example.invalid/a www.example.invalid user@example.invalid ~~strike~~ **bold** \u{202E}safe";
        $report['platform']['selection'] = 'shopware';
        $report['platform']['routes'] = [[
            'controller' => 'Fixture\\Controller', 'method' => 'show', 'name' => '```', 'path' => '',
            'methods' => [], 'scope' => [],
        ], [
            'controller' => 'Fixture\\Controller', 'method' => 'show', 'name' => ' embedded `tick` ', 'path' => ' leading and trailing ',
            'methods' => [], 'scope' => [],
        ]];
        $safeReport = $report;
        $safeReport['target'] = 'ordinary target';
        $expectedHeadingCount = preg_match_all('/^#{1,6} /m', (new MarkdownReportRenderer())->renderReport($safeReport));
        $markdown = (new MarkdownReportRenderer())->renderReport($report);
        preg_match_all('/^#{1,6} /m', $markdown, $headings);

        self::assertSame($expectedHeadingCount, count($headings[0]));
        self::assertStringNotContainsString('<script>', $markdown);
        self::assertStringNotContainsString('&lt;img', $markdown);
        self::assertStringContainsString('https://example.invalid/a', $markdown);
        self::assertStringContainsString('www.example.invalid', $markdown);
        self::assertStringContainsString('user@example.invalid', $markdown);
        self::assertMatchesRegularExpression('/`https:\/\/example\.invalid\/a`/', $markdown);
        self::assertMatchesRegularExpression('/`www\.example\.invalid`/', $markdown);
        self::assertMatchesRegularExpression('/`user@example\.invalid`/', $markdown);
        self::assertStringContainsString('\\~\\~strike\\~\\~', $markdown);
        self::assertStringContainsString('\\*\\*bold\\*\\*', $markdown);
        self::assertStringContainsString('embedded `tick`', $markdown);
        self::assertStringContainsString('  leading and trailing  ', $markdown);
        self::assertStringContainsString('∅', $markdown);
        self::assertStringContainsString('```` ``` ````', $markdown);
        self::assertStringNotContainsString("\u{202E}", $markdown);
    }

    public function testEvidenceReferenceLimitNeverEmitsDanglingShortReference(): void
    {
        $report = $this->report();
        $factMap = [];
        $facts = [];
        $evidence = [];
        for ($number = 1; $number <= 301; $number++) {
            $factId = 'fact-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $evidenceId = 'evidence-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $factMap['entry-' . $number] = $factId;
            $facts[] = ['id' => $factId, 'evidence_id' => $evidenceId];
            $evidence[] = ['id' => $evidenceId, 'path' => 'src/Example.php', 'start_line' => $number, 'end_line' => $number];
        }
        $report['platform']['plugin_metadata'] = ['fact_ids' => (object) $factMap];
        $report['platform']['detection'] = ['fact_ids' => (object) ['repeat' => 'fact-001']];
        $report['facts'] = $facts;
        $report['evidence'] = $evidence;
        $markdown = (new MarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('[F300]', $markdown);
        self::assertStringNotContainsString('[F301]', $markdown);
        self::assertStringContainsString('1 evidence references omitted by the presentation limit', $markdown);
        self::assertSame(1, substr_count($markdown, 'Fact `fact-001`;'));
        self::assertStringContainsString('[F001]', $markdown);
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
