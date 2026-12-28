<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use ExtensionLens\Ai\HttpResponse;
use ExtensionLens\Ai\OpenAiProviderFactory;
use ExtensionLens\Application\ApplicationFactory;
use ExtensionLens\Report\Presentation\MarkdownReportRenderer;
use ExtensionLens\Tests\Support\MockedAiProviderFactory;
use ExtensionLens\Tests\Support\QueueHttpTransport;
use ExtensionLens\Tests\Support\SplitConsoleOutput;
use Opis\JsonSchema\Resolvers\SchemaResolver;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Tester\ApplicationTester;

final class AnalyzeCommandTest extends TestCase
{
    public function testAiDiagnosticsStayOnStderrAndRequestOptionsReachProviderTransport(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key-do-not-log');
        $providerPayload = json_encode([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"observations":[],"unknowns":[]}']]]],
            'usage' => ['input_tokens' => 80, 'output_tokens' => 12, 'total_tokens' => 92],
        ], JSON_THROW_ON_ERROR);
        $transport = new QueueHttpTransport(new HttpResponse(200, $providerPayload));
        $factory = new OpenAiProviderFactory($transport);
        $application = (new ApplicationFactory($factory))->create();
        $stdout = fopen('php://temp', 'w+b');
        $stderr = fopen('php://temp', 'w+b');
        self::assertIsResource($stdout);
        self::assertIsResource($stderr);

        try {
            $exitCode = $application->run(new ArrayInput([
                'command' => 'analyze',
                'target' => 'fixtures/shopware/SyntheticIntegration',
                '--semantic' => 'ai',
                '--ai-provider' => 'openai',
                '--ai-model' => 'fixture-model',
                '--ai-context' => 'facts-only',
                '--ai-max-request-bytes' => '65536',
                '--ai-max-output-tokens' => '768',
                '--ai-timeout-seconds' => '75',
                '--ai-diagnostics' => true,
                '--allow-ai-transmission' => true,
            ]), new SplitConsoleOutput($stdout, $stderr));

            rewind($stdout);
            rewind($stderr);
            $reportOutput = stream_get_contents($stdout);
            $diagnosticOutput = stream_get_contents($stderr);
            self::assertIsString($reportOutput);
            self::assertIsString($diagnosticOutput);
            $report = json_decode($reportOutput, true, flags: JSON_THROW_ON_ERROR);
            $request = json_decode($transport->calls[0]['body'], true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(0, $exitCode);
            self::assertSame('6.0.0', $report['schema_version']);
            self::assertArrayNotHasKey('diagnostics', $report);
            self::assertSame(1, count($transport->calls));
            self::assertSame(768, $request['max_output_tokens']);
            self::assertSame(75, $transport->calls[0]['timeout']);
            self::assertStringContainsString('model=fixture-model', $diagnosticOutput);
            self::assertStringContainsString('max_output_tokens=768', $diagnosticOutput);
            self::assertStringContainsString('timeout_seconds=75', $diagnosticOutput);
            self::assertStringContainsString('http_status=200', $diagnosticOutput);
            self::assertStringContainsString('input_tokens=80', $diagnosticOutput);
            self::assertStringContainsString('output_tokens=12', $diagnosticOutput);
            self::assertStringContainsString('elapsed_ms=', $diagnosticOutput);
            self::assertStringNotContainsString('fixture-key-do-not-log', $diagnosticOutput);
            self::assertStringNotContainsString('fixture-key-do-not-log', $reportOutput);
            self::assertStringNotContainsString('observations', $diagnosticOutput);
        } finally {
            fclose($stdout);
            fclose($stderr);
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testInvalidAiTimeoutIsRejectedBeforeProviderFactoryOrTransport(): void
    {
        foreach (['0', '181', 'not-an-integer'] as $timeout) {
            $transport = new QueueHttpTransport(new HttpResponse(200, '{}'));
            $tester = new ApplicationTester((new ApplicationFactory(new OpenAiProviderFactory($transport)))->create());
            $exitCode = $tester->run([
                'command' => 'analyze',
                'target' => 'fixtures/shopware/SyntheticIntegration',
                '--semantic' => 'ai',
                '--ai-provider' => 'openai',
                '--ai-model' => 'fixture-model',
                '--ai-timeout-seconds' => $timeout,
                '--allow-ai-transmission' => true,
            ]);

            self::assertSame(2, $exitCode);
            self::assertSame([], $transport->calls);
        }
    }

    public function testHelpDescribesImplementedLocalSourceAnalysis(): void
    {
        $description = (new ApplicationFactory())->create()->find('analyze')->getDescription();

        self::assertStringContainsString('statically supported platform declarations', $description);
        self::assertStringNotContainsString('not yet available', $description);
    }

    public function testMarkdownSemanticModeRendersAllFixtureCapabilitiesAndEvidence(): void
    {
        $jsonTester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $jsonTester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static']));
        $jsonReport = json_decode($jsonTester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $dependencyFactId = $jsonReport['platform']['plugin_metadata']['fact_ids']['dependency:shopware/core'];
        $dependencyFact = current(array_filter($jsonReport['facts'], static fn (array $fact): bool => $fact['id'] === $dependencyFactId));
        $dependencyEvidence = current(array_filter($jsonReport['evidence'], static fn (array $item): bool => $item['id'] === $dependencyFact['evidence_id']));

        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static', '--format' => 'markdown']);
        $display = $tester->getDisplay();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('## Functional capabilities', $display);
        self::assertStringContainsString('## Component relationships', $display);
        self::assertStringContainsString('## Evidence references', $display);
        self::assertStringContainsString('Declared compatibility:', $display);
        self::assertStringContainsString('`shopware/core: ^6.6 || ^6.7`', $display);
        self::assertStringContainsString('Metadata evidence: [F', $display);
        self::assertStringContainsString('Detection evidence: [F', $display);
        self::assertStringContainsString('Fact `' . $dependencyFactId . '`; evidence `' . $dependencyFact['evidence_id'] . '`', $display);
        self::assertStringContainsString('`' . $dependencyEvidence['path'] . '`:' . $dependencyEvidence['start_line'], $display);
        self::assertStringContainsString('Dynamic DAL entity name', $display);
        self::assertStringContainsString('class-level route declarations are not standalone endpoints', $display);
        self::assertStringContainsString('No database operation category was statically classified', $display);
        self::assertStringContainsString('abstract=no, autowire=unknown, autoconfigure=unknown', $display);
        self::assertStringContainsString('source format XML', $display);
        self::assertStringContainsString('decoration priority unknown', $display);
        foreach (['HTTP entry point', 'Event-driven integration', 'CLI command', 'Scheduled processing', 'Configuration access', 'Database migration', 'Data abstraction layer integration', 'Plugin lifecycle', 'Service decoration'] as $category) {
            self::assertStringContainsString($category, $display);
        }
    }

    public function testDefaultJsonOutputRemainsByteIdenticalToExplicitJsonFormat(): void
    {
        $default = new ApplicationTester((new ApplicationFactory())->create());
        $explicit = new ApplicationTester((new ApplicationFactory())->create());
        $arguments = ['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration'];

        self::assertSame(0, $default->run($arguments));
        self::assertSame(0, $explicit->run([...$arguments, '--format' => 'json']));
        self::assertSame($default->getDisplay(), $explicit->getDisplay());
    }

    public function testStaticQaProducesV7JsonAndMarkdownWithoutChangingDefault(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--qa' => 'static']);
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(0, $exitCode);
        self::assertSame('7.0.1', $report['schema_version']);
        self::assertSame('4.0.0', $report['upstream_report']['schema_version']);
        self::assertArrayHasKey('facts', $report['upstream_report']);
        self::assertNotEmpty($report['qa']['scenarios']);
        self::assertArrayNotHasKey('verification_status', $report['qa']['scenarios'][0]);
        $this->assertValidV7(json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR));

        $markdownTester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $markdownTester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--qa' => 'static', '--format' => 'markdown']));
        self::assertStringContainsString('## Recommended QA checks', $markdownTester->getDisplay());
        self::assertStringContainsString('These are evidence-backed manual recommendations. They are not executed tests or verified results.', $markdownTester->getDisplay());
        self::assertStringContainsString('Overall v7 status:', $markdownTester->getDisplay());
        self::assertStringContainsString('Upstream report:** contract 4.0.0', $markdownTester->getDisplay());
        self::assertStringContainsString('Generated scenarios:', $markdownTester->getDisplay());
        self::assertStringContainsString('Omitted scenarios:', $markdownTester->getDisplay());
        $semanticMarkdownTester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $semanticMarkdownTester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static',
            '--qa' => 'static', '--format' => 'markdown',
        ]));
        self::assertStringContainsString('## Functional capabilities', $semanticMarkdownTester->getDisplay());
        self::assertStringContainsString('## Component relationships', $semanticMarkdownTester->getDisplay());

        $semanticQa = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $semanticQa->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static', '--qa' => 'static',
        ]));
        $this->assertValidV7(json_decode($semanticQa->getDisplay(), flags: JSON_THROW_ON_ERROR));
    }

    public function testDalFixtureProducesSchemaValidScannerReportsV4ThroughV7IncludingOfflineV6Preview(): void
    {
        $target = sys_get_temp_dir() . '/extension-lens-dal-cli-' . bin2hex(random_bytes(5));
        mkdir($target . '/src', 0777, true);
        file_put_contents($target . '/composer.json', json_encode([
            'name' => 'fixture/dal-cli',
            'type' => 'shopware-platform-plugin',
            'require' => ['shopware/core' => '^6.7'],
            'extra' => ['shopware-plugin-class' => 'Fixture\\Plugin'],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($target . '/src/Definition.php', <<<'PHP'
<?php
namespace Fixture;
final class Definition extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public const ENTITY_NAME = 'fixture_dal_cli';
    public function getEntityName(): string { return self::ENTITY_NAME; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection
    {
        return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField('name_column', 'name'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField('parent', 'parent_id', self::class),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField('children', self::class, 'parent_id'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField('tags', self::class, self::class, 'entity_id', 'tag_id'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField('dynamic_storage', $dynamicProperty),
        ]);
    }
}
PHP);
        try {
            $factory = new MockedAiProviderFactory();
            $runs = [
                [4, ['--platform' => 'shopware']],
                [5, ['--platform' => 'shopware', '--semantic' => 'static']],
                [6, ['--platform' => 'shopware', '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-preview' => true]],
                [7, ['--platform' => 'shopware', '--semantic' => 'static', '--qa' => 'static']],
            ];
            foreach ($runs as [$version, $options]) {
                $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
                $arguments = ['command' => 'analyze', 'target' => $target, ...$options];
                self::assertSame(0, $tester->run($arguments), 'v' . $version . ' CLI report should be produced successfully.');
                $report = json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR);
                self::assertSame([4 => '4.0.0', 5 => '5.0.1', 6 => '6.0.0', 7 => '7.0.1'][$version], $report->schema_version);
                $this->assertValidReportSchema($report, $version);
                self::assertStringContainsString('fixture_dal_cli', $tester->getDisplay());
            }
            self::assertSame(0, $factory->creationCount, 'v6 preview must not create or call a provider.');
        } finally {
            @unlink($target . '/src/Definition.php');
            @unlink($target . '/composer.json');
            @rmdir($target . '/src');
            @rmdir($target);
        }
    }

    public function testDetailedAiContextPreviewIsRejectedWithQaBeforeProviderCreation(): void
    {
        $factory = new MockedAiProviderFactory();
        $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
        $exitCode = $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
            '--qa' => 'static', '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture',
            '--ai-preview' => true, '--ai-preview-context' => true,
        ]);
        self::assertSame(2, $exitCode);
        self::assertSame(0, $factory->creationCount);
        self::assertStringContainsString('--ai-preview-context cannot be combined with --qa=static', $tester->getDisplay());
    }

    public function testMetadataPreviewAndAuthorizedAiComposeWithQaWithoutExtraProviderCall(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY');
        $factory = new MockedAiProviderFactory();
        try {
            $preview = new ApplicationTester((new ApplicationFactory($factory))->create());
            self::assertSame(0, $preview->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--qa' => 'static',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture', '--ai-preview' => true,
            ]));
            $previewReport = json_decode($preview->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame('7.0.1', $previewReport['schema_version']);
            self::assertSame('PREVIEW', $previewReport['analysis']['ai_status']);
            self::assertNotEmpty($previewReport['qa']['scenarios']);
            $this->assertValidV7(json_decode($preview->getDisplay(), flags: JSON_THROW_ON_ERROR));
            self::assertSame(0, $factory->creationCount);

            putenv('OPENAI_API_KEY=fixture-key');
            $authorizedFactory = new MockedAiProviderFactory();
            $authorized = new ApplicationTester((new ApplicationFactory($authorizedFactory))->create());
            self::assertSame(0, $authorized->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--qa' => 'static',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture', '--allow-ai-transmission' => true,
            ]));
            $report = json_decode($authorized->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame('PARTIAL', $report['analysis']['ai_status']);
            self::assertNotEmpty($report['qa']['scenarios']);
            self::assertSame(1, $authorizedFactory->creationCount);
            self::assertSame(1, $authorizedFactory->provider?->interpretationCount);
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testAiFailureKeepsStaticQaRecommendationsAndExitCodeFour(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key');
        try {
            $factory = new MockedAiProviderFactory(true);
            $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--qa' => 'static',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture', '--allow-ai-transmission' => true,
            ]);
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(4, $exitCode);
            self::assertSame('FAILED', $report['analysis']['ai_status']);
            self::assertNotEmpty($report['qa']['scenarios']);
            self::assertSame('PARTIAL', $report['qa']['status']);
            $this->assertValidV7(json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR));
            self::assertSame(1, $factory->provider?->interpretationCount);
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testEmptyTargetQaReportValidatesAsNotAnalyzed(): void
    {
        $target = sys_get_temp_dir() . '/extension-lens-qa-empty-' . bin2hex(random_bytes(5));
        mkdir($target);
        try {
            $tester = new ApplicationTester((new ApplicationFactory())->create());
            self::assertSame(3, $tester->run(['command' => 'analyze', 'target' => $target, '--qa' => 'static']));
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
            self::assertSame('NOT_ANALYZED', $report['qa']['status']);
            $this->assertValidV7(json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR));
        } finally {
            rmdir($target);
        }
    }

    public function testMarkdownSourceOnlyAndEmptyReportsDistinguishNotAnalyzedPlatform(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--platform' => 'none', '--format' => 'markdown']));
        self::assertStringContainsString('Shopware-specific integration points were not analyzed', $tester->getDisplay());

        $target = sys_get_temp_dir() . '/extension-lens-markdown-empty-' . bin2hex(random_bytes(5));
        mkdir($target);
        try {
            $tester = new ApplicationTester((new ApplicationFactory())->create());
            self::assertSame(3, $tester->run(['command' => 'analyze', 'target' => $target, '--format' => 'markdown']));
            self::assertStringContainsString('**Status:** NOT_ANALYZED', $tester->getDisplay());
            self::assertStringContainsString('No evidence-backed findings were included.', $tester->getDisplay());
        } finally {
            rmdir($target);
        }
    }

    public function testInvalidFormatAndDetailedPreviewMarkdownAreRejectedWithoutReport(): void
    {
        foreach ([
            ['--format' => 'html'],
            ['--format' => 'markdown', '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture', '--ai-preview' => true, '--ai-preview-context' => true],
        ] as $options) {
            $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
            $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', ...$options]);
            self::assertSame(2, $exitCode);
            self::assertStringNotContainsString('"schema_version"', $tester->getDisplay());
        }
    }

    public function testMetadataOnlyAiPreviewRendersMarkdownWithoutCredentialsOrProviderCreation(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY');
        $factory = new MockedAiProviderFactory(true);
        try {
            $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--format' => 'markdown',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-preview' => true,
            ]);
            $markdown = $tester->getDisplay();

            self::assertSame(0, $exitCode);
            self::assertStringContainsString('### AI analysis summary', $markdown);
            self::assertStringContainsString('AI interpretation status:** PREVIEW', $markdown);
            self::assertStringContainsString('no provider request was performed', $markdown);
            self::assertStringNotContainsString('$this->repository->search($id)', $markdown);
            self::assertSame(0, $factory->creationCount);
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    private function assertValidV7(object $report): void
    {
        $root = dirname(__DIR__, 2);
        $validator = new Validator();
        $resolver = new SchemaResolver();
        foreach (['report-v4.schema.json', 'report-v5.0.1.schema.json', 'report-v6.schema.json'] as $activeSchemaFile) {
            $resolver->registerRaw(json_decode(file_get_contents($root . '/docs/schemas/' . $activeSchemaFile), flags: JSON_THROW_ON_ERROR));
        }
        $validator->setResolver($resolver);
        $schema = json_decode(file_get_contents($root . '/docs/schemas/report-v7.0.1.schema.json'), flags: JSON_THROW_ON_ERROR);
        $result = $validator->validate($report, $schema);
        $error = $result->error();
        $summary = $error === null ? '' : $this->describeSchemaError($error);
        self::assertTrue($result->isValid(), $summary);
    }

    private function assertValidReportSchema(object $report, int $version): void
    {
        $root = dirname(__DIR__, 2);
        if ($version === 7) {
            $this->assertValidV7($report);

            return;
        }
        $schemaFile = $version === 5 ? 'report-v5.0.1.schema.json' : 'report-v' . $version . '.schema.json';
        $schema = json_decode(file_get_contents($root . '/docs/schemas/' . $schemaFile), flags: JSON_THROW_ON_ERROR);
        try {
            $result = (new Validator())->validate($report, $schema);
        } catch (\Throwable $error) {
            throw new \RuntimeException('Unable to validate serialized v' . $version . ' report.', 0, $error);
        }
        self::assertTrue($result->isValid(), 'Serialized v' . $version . ' DAL CLI report must match its frozen schema.');
    }

    private function describeSchemaError(\Opis\JsonSchema\Errors\ValidationError $error, int $depth = 0): string
    {
        $summary = $error->keyword() . ' ' . json_encode($error->args());
        if ($depth < 3) {
            foreach ($error->subErrors() as $child) {
                $summary .= ' [' . $this->describeSchemaError($child, $depth + 1) . ']';
            }
        }
        return $summary;
    }

    public function testNotAnalyzedMetadataPreviewRendersUnavailableMarkdownWithoutCredentialOrProvider(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY');
        $target = sys_get_temp_dir() . '/extension-lens-empty-ai-markdown-' . bin2hex(random_bytes(5));
        mkdir($target);
        $factory = new MockedAiProviderFactory(true);
        try {
            $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => $target, '--format' => 'markdown', '--semantic' => 'ai',
                '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-preview' => true,
            ]);

            self::assertSame(3, $exitCode);
            self::assertStringContainsString('Overall analysis status:** NOT_ANALYZED', $tester->getDisplay());
            self::assertStringContainsString('AI interpretation status:** PREVIEW', $tester->getDisplay());
            self::assertStringContainsString('AI unknowns', $tester->getDisplay());
            self::assertStringNotContainsString('AI interpretation completed without validated observations', $tester->getDisplay());
            self::assertSame(0, $factory->creationCount);
        } finally {
            rmdir($target);
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testAuthorizedAiMarkdownUsesOneFakeProviderCallAndKeepsUpstreamFindings(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key');
        $factory = new MockedAiProviderFactory();
        try {
            $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--format' => 'markdown',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
                '--ai-context' => 'selected-source', '--allow-ai-transmission' => true,
            ]);
            $markdown = $tester->getDisplay();

            self::assertSame(0, $exitCode);
            self::assertStringContainsString('## Integration points', $markdown);
            self::assertStringContainsString('## Functional capabilities', $markdown);
            self::assertStringContainsString('## Component relationships', $markdown);
            self::assertStringContainsString('### AI functional interpretation', $markdown);
            self::assertStringContainsString('Provider-generated interpretation of selected static evidence', $markdown);
            self::assertStringContainsString('### AI unknowns', $markdown);
            self::assertStringContainsString('[S001]', $markdown);
            self::assertStringContainsString('Selected excerpt `excerpt-', $markdown);
            self::assertStringNotContainsString('$this->repository->search($id)', $markdown);
            self::assertSame(1, $factory->creationCount);
            self::assertSame(1, $factory->provider?->interpretationCount);
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testMarkdownPresentationOfSameValidatedV6ReportPreservesUpstreamSemanticRecords(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key');
        try {
            $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory()))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'ai',
                '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-context' => 'facts-only',
                '--allow-ai-transmission' => true,
            ]);
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            $markdown = (new MarkdownReportRenderer())->renderReport($report);

            self::assertSame(0, $exitCode);
            self::assertSame('6.0.0', $report['schema_version']);
            self::assertNotEmpty($report['semantic']['capabilities']);
            self::assertNotEmpty($report['semantic']['relationships']);
            self::assertStringContainsString('## Functional capabilities', $markdown);
            self::assertStringContainsString('## Component relationships', $markdown);
            foreach ($report['semantic']['capabilities'] as $capability) {
                self::assertStringContainsString($capability['title'], $markdown);
            }
            foreach ([
                'Controller route', 'Subscriber handler', 'Scheduled task handler', 'Command method',
                'Data abstraction layer extension to definition',
            ] as $relationshipLabel) {
                self::assertStringContainsString($relationshipLabel, $markdown);
            }
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testAiProviderFailureRendersSafeMarkdownAndPreservesStaticFindingsWithExitFour(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key');
        try {
            $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--format' => 'markdown',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--allow-ai-transmission' => true,
            ]);

            self::assertSame(4, $exitCode);
            self::assertStringContainsString('## Integration points', $tester->getDisplay());
            self::assertStringContainsString('## Functional capabilities', $tester->getDisplay());
            self::assertStringContainsString('## Component relationships', $tester->getDisplay());
            self::assertStringContainsString('AI interpretation status:** FAILED', $tester->getDisplay());
            self::assertStringContainsString('AI error code:** MOCKED_FAILURE', $tester->getDisplay());
            self::assertStringContainsString('Provider interpretation was unavailable', $tester->getDisplay());
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testMarkdownWithAnsiFlagHasNoTerminalControlSequenceFromTarget(): void
    {
        $target = sys_get_temp_dir() . '/extension-lens-md-ansi-' . bin2hex(random_bytes(5)) . "\x1B[31m";
        mkdir($target);
        try {
            $tester = new ApplicationTester((new ApplicationFactory())->create());
            $tester->run(['command' => 'analyze', 'target' => $target, '--format' => 'markdown', '--ansi' => true]);
            self::assertStringNotContainsString("\x1B", $tester->getDisplay());
            self::assertStringContainsString('## Analysis summary', $tester->getDisplay());
        } finally {
            rmdir($target);
        }
    }

    public function testAnalyzeCommandPrintsSourceReportForExistingDirectory(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticPromotion']);

        $display = $tester->getDisplay();
        $report = json_decode($display, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(0, $exitCode);
        self::assertSame('4.0.0', $report['schema_version']);
        self::assertSame('SHOPWARE_INTEGRATION_ANALYSIS', $report['analysis']['stage']);
        self::assertSame('PARTIAL', $report['analysis']['status']);
        self::assertSame('fixtures/shopware/SyntheticPromotion', $report['target']);
        self::assertNotEmpty($report['source_index']['files']);
        self::assertNotEmpty($report['facts']);
    }

    public function testStaticSemanticModeIsOptInAndProducesV5WithoutChangingDefault(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration']));
        self::assertSame('4.0.0', json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR)['schema_version']);

        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--semantic' => 'static']));
        $display = $tester->getDisplay();
        $report = json_decode($display, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('5.0.1', $report['schema_version']);
        self::assertSame('SEMANTIC_ANALYSIS', $report['analysis']['stage']);
        self::assertNotEmpty($report['semantic']['capabilities']);
        self::assertNotEmpty($report['semantic']['relationships']);
        self::assertNotEmpty($report['facts']);
        foreach ([...$report['semantic']['capabilities'], ...$report['semantic']['relationships']] as $record) {
            foreach ($record['supporting_fact_ids'] as $factId) {
                self::assertContains($factId, array_column($report['facts'], 'id'));
            }
        }
    }

    public function testStaticSemanticModeWithSourceOnlySelectionMakesNoPlatformClaims(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--platform' => 'none', '--semantic' => 'static']));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('5.0.1', $report['schema_version']);
        self::assertSame('NOT_ANALYZED', $report['semantic']['coverage']['status']);
        self::assertSame([], $report['semantic']['capabilities']);
        self::assertSame([], $report['semantic']['relationships']);
    }

    public function testAiModeRequiresExplicitAuthorizationForBothContextModes(): void
    {
        foreach (['facts-only', 'selected-source'] as $context) {
            $tester = new ApplicationTester((new ApplicationFactory())->create());
            self::assertSame(2, $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-context' => $context,
            ]));
            self::assertStringContainsString('explicit --allow-ai-transmission', $tester->getDisplay());
        }
    }

    public function testAiOutputTokenLimitBelowProviderMinimumIsRejectedAsInvalidInput(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
        $exitCode = $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
            '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
            '--ai-preview' => true, '--ai-max-output-tokens' => '15',
        ]);

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('AI context limits must be valid integers', $tester->getDisplay());
    }

    public function testAiPreviewIsOfflineAndProducesValidatedV6ContextInventory(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
        $exitCode = $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
            '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
            '--ai-context' => 'selected-source', '--ai-preview' => true,
        ]);
        $display = $tester->getDisplay();
        $report = json_decode($display, true, flags: JSON_THROW_ON_ERROR);
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);

        self::assertSame(0, $exitCode);
        self::assertSame('6.0.0', $report['schema_version']);
        self::assertSame('PREVIEW', $report['ai']['status']);
        self::assertFalse($report['ai']['transmission']['authorized']);
        self::assertFalse($report['ai']['transmission']['attempted']);
        self::assertNotEmpty($report['ai']['context_coverage']['selected_files']);
        self::assertTrue((new Validator())->validate(json_decode($display, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
    }

    public function testInspectableAiPreviewIncludesTheExactSanitizedContextWithoutContactingProvider(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
        $exitCode = $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
            '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
            '--ai-context' => 'selected-source', '--ai-preview' => true, '--ai-preview-context' => true,
        ]);
        $display = $tester->getDisplay();
        $report = json_decode($display, true, flags: JSON_THROW_ON_ERROR);
        $preview = $report['ai']['preview_context'];
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);

        self::assertSame(0, $exitCode);
        self::assertSame(hash('sha256', $preview['context_json']), $preview['sha256']);
        self::assertSame($preview['context_bytes'], strlen($preview['context_json']));
        self::assertNotEmpty($preview['selected_fact_ids']);
        self::assertNotEmpty($preview['selected_excerpts']);
        self::assertSame(2048, $preview['limits']['max_output_tokens']);
        self::assertSame(32768, $preview['limits']['max_provider_request_bytes']);
        self::assertStringContainsString('$this->repository->search($id)', $display);
        self::assertTrue((new Validator())->validate(json_decode($display, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
    }

    public function testUnavailableUpstreamProducesSchemaValidNotAnalyzedAiReportWithoutProvider(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
        $target = sys_get_temp_dir() . '/extension-lens-ai-empty-' . bin2hex(random_bytes(5));
        mkdir($target);
        $exitCode = $tester->run([
            'command' => 'analyze', 'target' => $target,
            '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
            '--allow-ai-transmission' => true,
        ]);
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        rmdir($target);
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);

        self::assertSame(3, $exitCode);
        self::assertSame('NOT_ANALYZED', $report['analysis']['upstream_status']);
        self::assertSame('NOT_ANALYZED', $report['ai']['status']);
        self::assertFalse($report['ai']['transmission']['attempted']);
        self::assertSame([], $report['ai']['observations']);
        self::assertTrue((new Validator())->validate(json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR), $schema)->isValid());
    }

    public function testBothAiPreviewModesOnEmptyTargetAreSchemaValidAndOffline(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY');
        try {
            foreach ([false, true] as $inspectable) {
                $target = sys_get_temp_dir() . '/extension-lens-ai-empty-preview-' . bin2hex(random_bytes(5));
                mkdir($target);
                $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
                $arguments = [
                    'command' => 'analyze', 'target' => $target,
                    '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-preview' => true,
                ];
                if ($inspectable) {
                    $arguments['--ai-preview-context'] = true;
                }
                $exitCode = $tester->run($arguments);
                $display = $tester->getDisplay();
                $report = json_decode($display, true, flags: JSON_THROW_ON_ERROR);
                $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);

                self::assertSame(3, $exitCode);
                self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
                self::assertSame('NOT_ANALYZED', $report['analysis']['upstream_status']);
                self::assertSame('PREVIEW', $report['ai']['status']);
                self::assertFalse($report['ai']['transmission']['authorized']);
                self::assertFalse($report['ai']['transmission']['attempted']);
                self::assertSame($inspectable, is_array($report['ai']['preview_context']));
                self::assertTrue((new Validator())->validate(json_decode($display, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
                rmdir($target);
            }
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testExplicitAuthorizedAiRequestUsesFakeProviderAndKeepsInterpretationSeparate(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key');
        try {
            $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory()))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
                '--ai-context' => 'facts-only', '--allow-ai-transmission' => true,
            ]);
            $display = $tester->getDisplay();
            $report = json_decode($display, true, flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);

            self::assertSame(0, $exitCode);
            self::assertSame('6.0.0', $report['schema_version']);
            self::assertSame('mocked', $report['ai']['provider']);
            self::assertSame('PARTIAL', $report['ai']['status']);
            self::assertSame([], $report['ai']['context_coverage']['selected_files']);
            self::assertNotEmpty($report['ai']['observations']);
            self::assertNotEmpty($report['semantic']['capabilities']);
            self::assertStringNotContainsString('fixture-key', $tester->getDisplay());
            self::assertTrue((new Validator())->validate(json_decode($display, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testProviderFailureReturnsFourAndPreservesUpstreamReportWithoutRawDiagnostics(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY=fixture-key');
        try {
            $tester = new ApplicationTester((new ApplicationFactory(new MockedAiProviderFactory(true)))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
                '--ai-context' => 'facts-only', '--allow-ai-transmission' => true,
            ]);
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v6.schema.json'), flags: JSON_THROW_ON_ERROR);

            self::assertSame(4, $exitCode);
            self::assertSame('FAILED', $report['ai']['status']);
            self::assertSame('MOCKED_FAILURE', $report['ai']['error_code']);
            self::assertSame([], $report['ai']['observations']);
            self::assertNotEmpty($report['facts']);
            self::assertStringNotContainsString('provider contains confidential diagnostics', $tester->getDisplay());
            self::assertTrue((new Validator())->validate(json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testNotAnalyzedSemanticReportHasNoClaimsAndKeepsAnalysisExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $target = sys_get_temp_dir() . '/extension-lens-empty-' . bin2hex(random_bytes(5));
        self::assertTrue(mkdir($target));
        try {
            $exitCode = $tester->run(['command' => 'analyze', 'target' => $target, '--semantic' => 'static']);
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(3, $exitCode);
            self::assertSame('NOT_ANALYZED', $report['analysis']['status']);
            self::assertSame([], $report['semantic']['capabilities']);
            self::assertSame([], $report['semantic']['relationships']);
            self::assertSame('NOT_ANALYZED', $report['semantic']['coverage']['status']);
        } finally {
            rmdir($target);
        }
    }

    public function testAiModeDoesNotRequireCredentialsOrCallProviderWhenUpstreamIsNotAnalyzed(): void
    {
        $previousKey = getenv('OPENAI_API_KEY');
        putenv('OPENAI_API_KEY');
        $target = sys_get_temp_dir() . '/extension-lens-ai-empty-' . bin2hex(random_bytes(5));
        self::assertTrue(mkdir($target));
        try {
            $factory = new MockedAiProviderFactory();
            $tester = new ApplicationTester((new ApplicationFactory($factory))->create());
            $exitCode = $tester->run([
                'command' => 'analyze', 'target' => $target,
                '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model',
                '--allow-ai-transmission' => true,
            ]);
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(3, $exitCode);
            self::assertSame('NOT_ANALYZED', $report['ai']['status']);
            self::assertSame([], $report['ai']['observations']);
            self::assertSame([], $report['ai']['unknowns']);
            self::assertFalse($report['ai']['transmission']['attempted']);
        } finally {
            rmdir($target);
            if (is_string($previousKey)) {
                putenv('OPENAI_API_KEY=' . $previousKey);
            } else {
                putenv('OPENAI_API_KEY');
            }
        }
    }

    public function testEmptyTargetReturnsInvalidInputExitCode(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());

        self::assertSame(2, $tester->run(['command' => 'analyze', 'target' => " \t"]));
    }

    public function testPlatformCanBeDisabledAndUnknownPlatformIsInvalidInput(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $exitCode = $tester->run([
            'command' => 'analyze',
            'target' => 'fixtures/shopware/SyntheticPromotion',
            '--platform' => 'none',
        ]);
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(0, $exitCode);
        self::assertSame('none', $report['platform']['selection']);
        self::assertSame('SOURCE_INDEX', $report['analysis']['stage']);
        self::assertSame([], $report['platform']['services']);
        self::assertSame([], $report['platform']['routes']);
        self::assertSame([], $report['platform']['scheduled_tasks']);
        self::assertSame([], $report['platform']['services']);

        $invalid = new ApplicationTester((new ApplicationFactory())->create());
        self::assertSame(2, $invalid->run([
            'command' => 'analyze',
            'target' => 'fixtures/shopware/SyntheticPromotion',
            '--platform' => 'unknown',
        ]));
        self::assertStringContainsString('platform must be one of', $invalid->getDisplay());
    }

    public function testTargetIsPreservedAsRawJsonWithAnsiEnabled(): void
    {
        $parent = sys_get_temp_dir() . '/extension-<error>risk & café<';
        $target = $parent . '/error>-\u{001B}[31m-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($parent));
        self::assertTrue(mkdir($target));
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        try {
            $exitCode = $tester->run([
                'command' => 'analyze',
                'target' => $target,
                '--ansi' => true,
            ]);

            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(3, $exitCode);
            self::assertSame($target, $report['target']);
        } finally {
            rmdir($target);
            rmdir($parent);
        }
    }
}
