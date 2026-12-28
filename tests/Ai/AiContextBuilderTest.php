<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiAnalysisService;
use ExtensionLens\Ai\AiContextBuilder;
use ExtensionLens\Ai\AiContextLimits;
use ExtensionLens\Ai\AiContextMode;
use ExtensionLens\Ai\AiDiagnosticsFormatter;
use ExtensionLens\Ai\AiProviderException;
use ExtensionLens\Ai\AiProviderInterface;
use ExtensionLens\Ai\AiRequest;
use ExtensionLens\Ai\AiResponse;
use ExtensionLens\Ai\HttpResponse;
use ExtensionLens\Ai\OpenAiProvider;
use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Source\SourceScanner;
use ExtensionLens\Tests\Support\QueueHttpTransport;
use PHPUnit\Framework\TestCase;

final class AiContextBuilderTest extends TestCase
{
    public function testFactsOnlyAndSelectedSourceUseBoundedDeterministicContext(): void
    {
        [$source, $report] = $this->fixture();
        $factsOnly = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($report, $source->ast->sourceIndex, AiContextMode::FactsOnly);
        $selected = (new AiContextBuilder(new AiContextLimits(700, 3, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource);

        self::assertSame([], json_decode($factsOnly->json, true, flags: JSON_THROW_ON_ERROR)['source_excerpts']);
        self::assertSame([], $factsOnly->selectedFiles);
        self::assertNotEmpty($selected->selectedFiles);
        self::assertLessThanOrEqual(3, count($selected->selectedFiles));
        foreach ($selected->selectedFiles as $file) {
            self::assertLessThanOrEqual(700, $file['bytes']);
            self::assertContains($file['excerpt_id'], $selected->evidenceIds);
        }
        self::assertSame($selected->json, (new AiContextBuilder(new AiContextLimits(700, 3, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource)->json);
    }

    public function testCommonSecretValuesAreRedactedAndSensitiveFileCategoriesExcluded(): void
    {
        [$source, $report] = $this->fixture();
        $report['facts'][0]['details'] = (object) ['sample' => 'api_key="sk-123456789012345678901234"'];
        $context = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($report, $source->ast->sourceIndex, AiContextMode::FactsOnly);

        self::assertStringNotContainsString('sk-123456789012345678901234', $context->json);
        self::assertStringContainsString('[REDACTED]', $context->json);

        $sensitive = $report;
        $evidenceId = $sensitive['facts'][0]['evidence_id'];
        foreach ($sensitive['evidence'] as &$item) {
            if ($item['id'] === $evidenceId) {
                $item['path'] = 'config/secrets.json';
            }
        }
        unset($item);
        $excluded = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($sensitive, $source->ast->sourceIndex, AiContextMode::FactsOnly);
        self::assertNotContains($sensitive['facts'][0]['id'], $excluded->factIds);
        self::assertStringContainsString('Sensitive file category was excluded', implode(' ', $excluded->limitations));
    }

    public function testInspectablePreviewMatchesSanitizedRequestAndEntryPointImplementationIsSelected(): void
    {
        [$source, $report] = $this->fixture();
        $context = (new AiContextBuilder(new AiContextLimits(700, 20, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource);
        $payload = json_decode($context->json, true, flags: JSON_THROW_ON_ERROR);
        $preview = $context->inspectablePreview();

        self::assertSame(hash('sha256', $context->json), $preview['sha256']);
        self::assertSame(strlen($context->json), $preview['context_bytes']);
        self::assertSame($payload, $preview['context']);
        self::assertSame($context->factIds, $preview['selected_fact_ids']);
        self::assertSame($context->selectedFiles, $preview['selected_excerpts']);
        $controller = array_values(array_filter($payload['source_excerpts'], static fn (array $excerpt): bool => str_contains($excerpt['path'], 'Controller.php')));
        self::assertNotEmpty($controller);
        self::assertStringContainsString("if (\$id === '')", $controller[0]['text']);
        self::assertStringContainsString('$this->repository->search($id)', $controller[0]['text']);
        self::assertLessThanOrEqual(700, $controller[0]['bytes']);
        self::assertSame($controller[0]['selected_start_line'] + substr_count($controller[0]['text'], "\n"), $controller[0]['selected_end_line']);
    }

    public function testMultilinePrivateKeyRedactionPreservesSourceLinesForFullAndTruncatedExcerpts(): void
    {
        [$source, $report] = $this->fixture();
        $fullContext = (new AiContextBuilder(new AiContextLimits(4096, 20, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource);
        $fullPayload = json_decode($fullContext->json, true, flags: JSON_THROW_ON_ERROR);
        $full = array_values(array_filter($fullPayload['source_excerpts'], static fn (array $excerpt): bool => str_contains($excerpt['path'], 'Controller.php')))[0];

        self::assertTrue($full['redacted']);
        self::assertFalse($full['truncated']);
        self::assertStringNotContainsString('opaque synthetic credential', $full['text']);
        self::assertStringNotContainsString('synthetic opaque fixture line alpha', $full['text']);
        self::assertStringContainsString('[REDACTED PRIVATE KEY]', $full['text']);
        self::assertStringContainsString('$this->repository->search($id)', $full['text']);
        self::assertSame($full['original_end_line'], $full['selected_end_line']);
        self::assertSame($full['original_end_line'] - $full['original_start_line'], substr_count($full['text'], "\n"));

        $maxBytes = strlen($full['text']) - 2;
        $truncatedContext = (new AiContextBuilder(new AiContextLimits($maxBytes, 20, 30000, 50)))->build($report, $source->ast->sourceIndex, AiContextMode::SelectedSource);
        $truncatedPayload = json_decode($truncatedContext->json, true, flags: JSON_THROW_ON_ERROR);
        $truncated = array_values(array_filter($truncatedPayload['source_excerpts'], static fn (array $excerpt): bool => str_contains($excerpt['path'], 'Controller.php')))[0];

        self::assertTrue($truncated['truncated']);
        self::assertTrue($truncated['redacted']);
        self::assertStringNotContainsString('opaque synthetic credential', $truncated['text']);
        self::assertStringContainsString('$this->repository->search($id)', $truncated['text']);
        self::assertSame($truncated['selected_start_line'] + substr_count($truncated['text'], "\n"), $truncated['selected_end_line']);
        self::assertLessThanOrEqual($truncated['original_end_line'], $truncated['selected_end_line']);
    }

    public function testCredentialShapesAndSensitiveDirectoriesAreFiltered(): void
    {
        [$source, $report] = $this->fixture();
        $report['facts'][0]['details'] = [
            'php_config' => ['api_key' => 'fake_php_credential_123'],
            'authorization' => 'Bearer fake_bearer_credential_123456789',
            'connection' => 'mysql://fixture_user:fake_db_password@fixture.local/example',
            'yaml' => "nested:\n  password: 'fake yaml password 123'",
            'headers' => "Authorization: Bearer opaque-bearer-fixture\nAuthorization: Basic opaque-basic-fixture",
            'php_header' => '$headers = ["Authorization" => "Bearer opaque-php-fixture"];',
            'json' => '{"Authorization":"Basic opaque-json-fixture"}',
            'nested' => ['options' => ['authorization' => 'Bearer opaque-nested-fixture']],
            'standalone_bearer' => 'Bearer opaque-standalone-bearer-fixture',
            'standalone_basic' => 'Basic opaque-standalone-basic-fixture',
        ];
        $context = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($report, $source->ast->sourceIndex, AiContextMode::FactsOnly);
        foreach (['fake_php_credential_123', 'fake_bearer_credential_123456789', 'fake_db_password', 'fake yaml password 123', 'opaque-bearer-fixture', 'opaque-basic-fixture', 'opaque-php-fixture', 'opaque-json-fixture', 'opaque-nested-fixture', 'opaque-standalone-bearer-fixture', 'opaque-standalone-basic-fixture'] as $sensitiveValue) {
            self::assertStringNotContainsString($sensitiveValue, $context->json);
        }
        $providerPayload = json_encode(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"observations":[],"unknowns":[]}']]]]], JSON_THROW_ON_ERROR);
        $transport = new QueueHttpTransport(new HttpResponse(200, $providerPayload));
        (new OpenAiProvider($transport, 'fixture-api-key'))->interpret(new AiRequest('fixture-model', $context, 65536));
        foreach (['opaque-bearer-fixture', 'opaque-basic-fixture', 'opaque-php-fixture', 'opaque-json-fixture', 'opaque-nested-fixture', 'opaque-standalone-bearer-fixture', 'opaque-standalone-basic-fixture'] as $sensitiveValue) {
            self::assertStringNotContainsString($sensitiveValue, $transport->calls[0]['body']);
        }

        $sensitive = $report;
        $evidenceId = $sensitive['facts'][0]['evidence_id'];
        foreach ($sensitive['evidence'] as &$item) {
            if ($item['id'] === $evidenceId) {
                $item['path'] = 'config/credentials/runtime.json';
            }
        }
        unset($item);
        $excluded = (new AiContextBuilder(new AiContextLimits(maxRequestBytes: 30000)))->build($sensitive, $source->ast->sourceIndex, AiContextMode::FactsOnly);
        self::assertNotContains($sensitive['facts'][0]['id'], $excluded->factIds);
    }

    public function testEmptyFilteredContextDoesNotRequestProvider(): void
    {
        [$source, $report] = $this->fixture();
        $report['facts'] = [];
        $report['evidence'] = [];
        $report['semantic']['capabilities'] = [];
        $report['semantic']['relationships'] = [];
        $result = (new AiAnalysisService(new AiContextBuilder()))->analyze($report, $source->ast->sourceIndex, AiContextMode::FactsOnly, 'fixture-model', null, true, providerName: 'mocked');

        self::assertSame('NOT_ANALYZED', $result->status);
        self::assertTrue($result->transmissionAuthorized);
        self::assertFalse($result->providerRequestAttempted);
        self::assertSame([], $result->context?->factIds);
        $preview = (new AiAnalysisService(new AiContextBuilder()))->preview($report, $source->ast->sourceIndex, AiContextMode::FactsOnly, 'mocked', 'fixture-model', inspectable: true);
        self::assertSame('PREVIEW', $preview->status);
        self::assertFalse($preview->providerRequestAttempted);
        self::assertTrue($preview->inspectablePreview);
    }

    public function testLocalProviderRejectionDoesNotClaimTransportAttempt(): void
    {
        [$source, $report] = $this->fixture();
        $provider = new class () implements AiProviderInterface {
            public function name(): string
            {
                return 'fixture';
            }

            public function interpret(AiRequest $request): AiResponse
            {
                throw new AiProviderException('REQUEST_LIMIT', false);
            }
        };
        $result = (new AiAnalysisService())->analyze($report, $source->ast->sourceIndex, AiContextMode::FactsOnly, 'fixture-model', $provider, true);

        self::assertSame('FAILED', $result->status);
        self::assertSame('REQUEST_LIMIT', $result->errorCode);
        self::assertTrue($result->transmissionAuthorized);
        self::assertFalse($result->providerRequestAttempted);
    }

    public function testProviderFailureDiagnosticsMatchReportWhenProviderDoesNotPopulateExecutionMetadata(): void
    {
        [$source, $report] = $this->fixture();
        $provider = new class () implements AiProviderInterface {
            public function name(): string
            {
                return 'fixture';
            }

            public function interpret(AiRequest $request): AiResponse
            {
                throw new AiProviderException('MOCKED_FAILURE');
            }
        };
        $result = (new AiAnalysisService())->analyze($report, $source->ast->sourceIndex, AiContextMode::FactsOnly, 'fixture-model', $provider, true);
        $diagnostics = (new AiDiagnosticsFormatter())->format($result, new AiContextLimits(), AiRequest::DEFAULT_TIMEOUT_SECONDS);

        self::assertTrue($result->providerRequestAttempted);
        self::assertTrue($result->toArray()['transmission']['attempted']);
        self::assertStringContainsString('request_attempted=yes', $diagnostics);
    }

    public function testReportTransmissionFlagIsAuthoritativeWhenProviderDiagnosticStateConflicts(): void
    {
        [$source, $report] = $this->fixture();
        $provider = new class () implements AiProviderInterface {
            public function name(): string
            {
                return 'fixture';
            }

            public function interpret(AiRequest $request): AiResponse
            {
                $request->diagnostics?->recordTransportFailure(true);
                throw new AiProviderException('LOCAL_REJECTION', false);
            }
        };
        $result = (new AiAnalysisService())->analyze($report, $source->ast->sourceIndex, AiContextMode::FactsOnly, 'fixture-model', $provider, true);
        $diagnostics = (new AiDiagnosticsFormatter())->format($result, new AiContextLimits(), AiRequest::DEFAULT_TIMEOUT_SECONDS);

        self::assertFalse($result->providerRequestAttempted);
        self::assertFalse($result->toArray()['transmission']['attempted']);
        self::assertStringContainsString('request_attempted=no', $diagnostics);
    }

    public function testSuccessfulProviderWithoutExecutionDiagnosticsMatchesReportAttemptFlag(): void
    {
        [$source, $report] = $this->fixture();
        $provider = new class () implements AiProviderInterface {
            public function name(): string
            {
                return 'fixture';
            }

            public function interpret(AiRequest $request): AiResponse
            {
                return new AiResponse([], []);
            }
        };
        $result = (new AiAnalysisService())->analyze($report, $source->ast->sourceIndex, AiContextMode::FactsOnly, 'fixture-model', $provider, true);
        $diagnostics = (new AiDiagnosticsFormatter())->format($result, new AiContextLimits(), AiRequest::DEFAULT_TIMEOUT_SECONDS);

        self::assertTrue($result->providerRequestAttempted);
        self::assertTrue($result->toArray()['transmission']['attempted']);
        self::assertStringContainsString('request_attempted=yes', $diagnostics);
    }

    /** @return array{\ExtensionLens\Analysis\SourceAnalysisResult, array<string, mixed>} */
    private function fixture(): array
    {
        $target = dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticIntegration';
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($target);
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $v4 = (new AdvancedPlatformReport('fixtures/shopware/SyntheticIntegration', $source, $platform))->toArray();
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
        $semantic = new SemanticReport('fixtures/shopware/SyntheticIntegration', $source, $platform, (new SemanticAnalyzer())->analyze($input));
        return [$source, $semantic->toArray()];
    }
}
