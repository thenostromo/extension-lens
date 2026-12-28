<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Report;

use ExtensionLens\Application\ApplicationFactory;
use ExtensionLens\Report\Presentation\SummaryMarkdownReportRenderer;
use ExtensionLens\Tests\Support\MockedAiProviderFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class SummaryMarkdownReportRendererTest extends TestCase
{
    public function testSummaryIsDeterministicGroupedAndTraceable(): void
    {
        $arguments = ['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static', '--qa' => 'static', '--format' => 'markdown', '--view' => 'summary'];
        $first = new ApplicationTester((new ApplicationFactory())->create());
        $second = new ApplicationTester((new ApplicationFactory())->create());

        self::assertSame(0, $first->run($arguments));
        self::assertSame(0, $second->run($arguments));
        $summary = $first->getDisplay();
        self::assertSame($summary, $second->getDisplay());
        self::assertLessThan(250, substr_count($summary, "\n"));
        foreach (['Extension overview', 'Functional summary', 'Areas with declared integrations', 'Integration points', 'Configuration', 'Data model', 'Recommended checks', 'Unknowns and limitations', 'Evidence appendix', 'Service decoration', 'RecordExtension', 'RebuildTaskHandler', 'StringField', 'Field `label`'] as $phrase) {
            self::assertStringContainsString($phrase, $summary);
        }
        self::assertStringContainsString('These are proposed manual checks, not executed tests or verified outcomes.', $summary);
        self::assertStringContainsString('Nothing here confirms runtime behavior.', $summary);
        self::assertStringContainsString('Upstream analysis status', $summary);
        self::assertStringContainsString('Overall QA report status', $summary);
        self::assertStringContainsString('QA generation status', $summary);
        self::assertStringContainsString('Presentation coverage', $summary);
        self::assertStringContainsString('decorates `Fixture\\SyntheticIntegration\\CommandFixture`', $summary);
        $overview = substr($summary, 0, (int) strpos($summary, '## Functional summary'));
        self::assertStringContainsString('A service declaration says', $overview);
        self::assertStringContainsString('[F005]', $overview);
        self::assertStringContainsString('Shared verification steps:', $summary);
        self::assertStringContainsString('Do not invoke unreviewed commands in production.', $summary);

        $appendix = substr($summary, (int) strpos($summary, '## Evidence appendix'));
        preg_match_all('/\[(F[0-9]{3})\]/', substr($summary, 0, (int) strpos($summary, '## Evidence appendix')), $bodyFacts);
        preg_match_all('/\[(F[0-9]{3})\]/', $appendix, $appendixFacts);
        self::assertNotEmpty($bodyFacts[1]);
        self::assertSame([], array_values(array_diff(array_unique($bodyFacts[1]), array_unique($appendixFacts[1]))));
        preg_match_all('/\[(Q[0-9]{3})\]/', substr($summary, 0, (int) strpos($summary, '## Evidence appendix')), $bodyScenarios);
        preg_match_all('/\[(Q[0-9]{3})\]/', $appendix, $appendixScenarios);
        self::assertNotEmpty($bodyScenarios[1]);
        self::assertSame([], array_values(array_diff(array_unique($bodyScenarios[1]), array_unique($appendixScenarios[1]))));
        self::assertStringContainsString('Migration1700000000', $summary);
        preg_match('/Migration1700000000[^\n]*\[(F[0-9]{3})\]/', $summary, $migrationReference);
        self::assertNotEmpty($migrationReference[1] ?? null);
        self::assertStringContainsString('[' . $migrationReference[1] . ']', $appendix);
        self::assertStringContainsString('src/Migration/Migration1700000000.php', $appendix);
        foreach (explode("\n", $appendix) as $line) {
            self::assertLessThan(700, strlen($line), 'Appendix lines should remain scannable while preserving original identifiers.');
        }
    }

    public function testSummarySelectionDoesNotChangeDefaultJsonOrDetailedMarkdown(): void
    {
        $defaultJson = new ApplicationTester((new ApplicationFactory())->create());
        $summaryJson = new ApplicationTester((new ApplicationFactory())->create());
        $detailed = new ApplicationTester((new ApplicationFactory())->create());
        $explicitDetailed = new ApplicationTester((new ApplicationFactory())->create());

        self::assertSame(0, $defaultJson->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration']));
        self::assertSame(2, $summaryJson->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--view' => 'summary']));
        self::assertSame(0, $detailed->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--format' => 'markdown']));
        self::assertSame(0, $explicitDetailed->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--format' => 'markdown', '--view' => 'detail']));
        self::assertSame('4.0.0', json_decode($defaultJson->getDisplay(), true, flags: JSON_THROW_ON_ERROR)['schema_version']);
        self::assertSame($detailed->getDisplay(), $explicitDetailed->getDisplay());
    }

    public function testSummaryRejectsAiModeBeforeProviderCreation(): void
    {
        $factory = new MockedAiProviderFactory();
        $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
        $exitCode = $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
            '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
            '--format' => 'markdown', '--view' => 'summary',
        ]);

        self::assertSame(2, $exitCode);
        self::assertSame(0, $factory->creationCount);
        self::assertStringContainsString('does not support AI mode', $tester->getDisplay());
    }

    public function testQaChecksCombineOnlyWhenTheirVerificationQuestionMatches(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
            '--semantic' => 'static', '--qa' => 'static',
        ]));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $scenario = null;
        foreach ($report['qa']['scenarios'] as $candidate) {
            if ($candidate['category'] === 'HTTP_ROUTE' && str_contains($candidate['verification_question'], 'resolve to')) {
                $scenario = $candidate;
                break;
            }
        }
        self::assertIsArray($scenario);
        $scenario['id'] = 'qa-summary-same-question';
        $scenario['title'] = 'A second declaration with the same verification objective';
        $scenario['verification_question'] = str_replace('Controller::show', 'OtherController::load', $scenario['verification_question']);
        $scenario['steps'] = ['Review the second handler under the same isolated safety setup.'];
        $report['qa']['scenarios'][] = $scenario;
        $scenario['id'] = 'qa-summary-different-question';
        $scenario['title'] = 'A distinct verification objective';
        $scenario['verification_question'] = 'Does this separate declaration have a distinct supported outcome?';
        $report['qa']['scenarios'][] = $scenario;
        $report['qa']['coverage']['scenario_count'] += 2;
        $report['qa']['coverage']['candidate_count'] += 2;

        $summary = (new SummaryMarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('(3 checks)', $summary);
        self::assertStringContainsString('Does this separate declaration have a distinct supported outcome?', $summary);
        self::assertStringContainsString('OtherController::load', $summary);
        self::assertStringContainsString('Review the second handler under the same isolated safety setup.', $summary);
        self::assertStringContainsString('Scenario-specific details:', $summary);
        self::assertStringContainsString('Shared prerequisites:', $summary);
        self::assertStringContainsString('Verification objectives:', $summary);
        self::assertStringContainsString('additional titles summarized', $summary);
    }

    public function testGroupedQaExplicitlyCountsOmittedScenarioSpecificInstructions(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static', '--qa' => 'static']));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $template = $report['qa']['scenarios'][0];
        $scenarios = [];
        for ($index = 1; $index <= 10; ++$index) {
            $scenario = $template;
            $scenario['id'] = 'qa-summary-detail-' . $index;
            $scenario['category'] = 'EL012_TEST_CATEGORY';
            $scenario['title'] = 'Grouped declaration ' . $index;
            $scenario['verification_question'] = 'Verify the supported declaration in isolation?';
            $scenario['steps'] = ['Inspect scenario-specific target ' . $index . ' in isolation.'];
            $scenarios[] = $scenario;
        }
        $report['qa']['scenarios'] = $scenarios;
        $report['qa']['coverage']['scenario_count'] = count($scenarios);
        $report['qa']['coverage']['candidate_count'] = count($scenarios);
        $report['qa']['coverage']['omitted_count'] = 0;

        $summary = (new SummaryMarkdownReportRenderer())->renderReport($report);
        self::assertStringContainsString('2 additional scenario-specific details omitted', $summary);
        $presentationCoverage = substr($summary, (int) strpos($summary, 'Presentation coverage'));
        self::assertStringContainsString('PARTIAL', $presentationCoverage);
        self::assertStringContainsString('Q010', substr($summary, (int) strpos($summary, '## Evidence appendix')));
    }

    public function testQaAndUnresolvedAppendixEntriesRemainVisibleWithoutFactReferences(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static', '--qa' => 'static']));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $report['upstream_report']['facts'] = [];
        $report['upstream_report']['evidence'] = [];
        $report['qa']['scenarios'] = [[
            'id' => 'qa-without-fact',
            'category' => 'UNRESOLVED_DECLARATION',
            'title' => 'Inspect an unresolved declaration',
            'reason' => 'A dynamic declaration could not be resolved.',
            'prerequisites' => ['Use a disposable test installation.'],
            'steps' => ['Review the declaration manually.'],
            'verification_question' => 'What does the dynamic declaration resolve to?',
            'limitations' => ['Static analysis does not resolve this expression.'],
            'fact_ids' => [],
            'evidence_ids' => [],
            'unresolved_references' => [[
                'locator' => 'unresolved:synthetic:17', 'kind' => 'DYNAMIC_DECLARATION', 'path' => 'src/Example.php', 'line' => 17,
            ]],
        ]];
        $report['qa']['coverage']['scenario_count'] = 1;
        $report['qa']['coverage']['candidate_count'] = 1;
        $report['qa']['coverage']['omitted_count'] = 0;

        $summary = (new SummaryMarkdownReportRenderer())->renderReport($report);
        $appendix = substr($summary, (int) strpos($summary, '## Evidence appendix'));
        self::assertStringContainsString('[Q001]', $summary);
        self::assertStringContainsString('[Q001]', $appendix);
        self::assertStringContainsString('[U001]', $summary);
        self::assertStringContainsString('[U001]', $appendix);
        self::assertStringContainsString('unresolved:synthetic:17', $appendix);
    }

    public function testMeaningfulPlatformSupportedCapabilityWinsTheBoundedSemanticSelection(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static']));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $httpFact = $report['semantic']['capabilities'][2]['supporting_fact_ids'][0] ?? null;
        self::assertIsString($httpFact);
        $report['semantic']['capabilities'] = [
            ['id' => 'cap-noise-a', 'category' => 'HTTP_ENTRY_POINT', 'title' => 'A filler', 'description' => 'Unrelated low-priority observation.', 'supporting_fact_ids' => []],
            ['id' => 'cap-noise-b', 'category' => 'HTTP_ENTRY_POINT', 'title' => 'B filler', 'description' => 'Another unrelated observation.', 'supporting_fact_ids' => []],
            ['id' => 'cap-route-priority', 'category' => 'HTTP_ENTRY_POINT', 'title' => 'Route-backed integration', 'description' => 'A meaningful route declaration is supported.', 'supporting_fact_ids' => [$httpFact]],
        ];
        $summary = (new SummaryMarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('A meaningful route declaration is supported.', $summary);
        self::assertStringNotContainsString('Another unrelated observation.', $summary);
    }

    public function testTargetDerivedMarkupIsRenderedAsLiteralText(): void
    {
        $json = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $json->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration']));
        $report = json_decode($json->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $report['platform']['plugin_metadata']['package_name'] = '[unsafe](https://example.invalid) <script>secret</script> ~~strike~~';
        $rendered = (new SummaryMarkdownReportRenderer())->renderReport($report);

        self::assertStringContainsString('`[unsafe](https://example.invalid) <script>secret</script> ~~strike~~`', $rendered);
        self::assertStringNotContainsString('**[unsafe]', $rendered);
    }
}
