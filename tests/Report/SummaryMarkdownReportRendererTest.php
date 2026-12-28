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
        self::assertLessThan(200, substr_count($summary, "\n"));
        foreach (['Extension overview', 'Functional summary', 'Areas with declared integrations', 'Integration points', 'Configuration', 'Data model', 'Recommended checks', 'Unknowns and limitations', 'Evidence appendix', 'Service decoration', 'RecordExtension', 'RebuildTaskHandler', 'StringField', 'field `label`'] as $phrase) {
            self::assertStringContainsString($phrase, $summary);
        }
        self::assertStringContainsString('These are proposed manual checks, not executed tests or verified outcomes.', $summary);
        self::assertStringContainsString('Nothing here confirms runtime behavior.', $summary);

        $appendix = substr($summary, (int) strpos($summary, '## Evidence appendix'));
        preg_match_all('/\[(F[0-9]{3})\]/', substr($summary, 0, (int) strpos($summary, '## Evidence appendix')), $bodyFacts);
        preg_match_all('/\[(F[0-9]{3})\]/', $appendix, $appendixFacts);
        self::assertNotEmpty($bodyFacts[1]);
        self::assertSame([], array_values(array_diff(array_unique($bodyFacts[1]), array_unique($appendixFacts[1]))));
        preg_match_all('/\[(Q[0-9]{3})\]/', substr($summary, 0, (int) strpos($summary, '## Evidence appendix')), $bodyScenarios);
        preg_match_all('/\[(Q[0-9]{3})\]/', $appendix, $appendixScenarios);
        self::assertNotEmpty($bodyScenarios[1]);
        self::assertSame([], array_values(array_diff(array_unique($bodyScenarios[1]), array_unique($appendixScenarios[1]))));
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
        self::assertStringContainsString('additional titles summarized', $summary);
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
