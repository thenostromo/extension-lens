<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiContext;
use ExtensionLens\Ai\AiContextMode;
use ExtensionLens\Ai\AiExecutionDiagnostics;
use ExtensionLens\Ai\AiProviderException;
use ExtensionLens\Ai\AiRequest;
use ExtensionLens\Ai\HttpResponse;
use ExtensionLens\Ai\OpenAiProvider;
use ExtensionLens\Tests\Support\QueueHttpTransport;
use PHPUnit\Framework\TestCase;

final class AiProviderTest extends TestCase
{
    public function testResponsesAdapterUsesStructuredOutputNoToolsAndDoesNotPutCredentialInBody(): void
    {
        $factId = 'fact-' . str_repeat('a', 64);
        $output = json_encode(['observations' => [['category' => 'PURPOSE', 'title' => 'Purpose', 'description' => 'Declared purpose.', 'supporting_fact_ids' => [$factId], 'source_evidence_ids' => [], 'limitations' => []]], 'unknowns' => []], JSON_THROW_ON_ERROR);
        $response = json_encode(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $output]]]], 'usage' => ['input_tokens' => 120, 'output_tokens' => 18, 'total_tokens' => 138]], JSON_THROW_ON_ERROR);
        $transport = new QueueHttpTransport(new HttpResponse(200, $response));
        $provider = new OpenAiProvider($transport, 'sk-test-secret-do-not-copy');
        $diagnostics = new AiExecutionDiagnostics();
        $request = new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{"facts":[]}', [], [$factId], [], []), maxOutputTokens: 512, timeoutSeconds: 90, diagnostics: $diagnostics);

        $parsed = $provider->interpret($request);
        self::assertCount(1, $parsed->observations);
        self::assertSame('https://api.openai.com/v1/responses', $transport->calls[0]['url']);
        self::assertStringNotContainsString('sk-test-secret-do-not-copy', $transport->calls[0]['body']);
        $payload = json_decode($transport->calls[0]['body'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(512, $payload['max_output_tokens']);
        self::assertFalse($payload['store']);
        self::assertSame([], $payload['tools']);
        self::assertSame('json_schema', $payload['text']['format']['type']);
        self::assertSame(90, $transport->calls[0]['timeout']);
        self::assertSame(200, $diagnostics->httpStatus());
        self::assertSame('completed', $diagnostics->providerStatus());
        self::assertSame(120, $diagnostics->inputTokens());
        self::assertSame(18, $diagnostics->outputTokens());
        self::assertSame(138, $diagnostics->totalTokens());
        self::assertNotNull($diagnostics->elapsedMilliseconds());
        self::assertTrue($diagnostics->requestAttempted());
    }

    public function testMalformedAndFailedProviderResponsesBecomeSafeFailures(): void
    {
        foreach ([new HttpResponse(200, '{bad-json'), new HttpResponse(503, 'provider contains confidential diagnostics')] as $response) {
            $provider = new OpenAiProvider(new QueueHttpTransport($response), 'fixture-key');
            try {
                $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], [])));
                self::fail('Expected provider failure.');
            } catch (AiProviderException $exception) {
                self::assertStringNotContainsString('confidential', $exception->getMessage());
            }
        }
    }

    public function testOutputTokenExhaustionRecordsSafeIncompleteReasonAndUsage(): void
    {
        $response = json_encode([
            'status' => 'incomplete',
            'incomplete_details' => ['reason' => 'max_output_tokens'],
            'output' => [],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 512, 'total_tokens' => 612],
        ], JSON_THROW_ON_ERROR);
        $diagnostics = new AiExecutionDiagnostics();
        $provider = new OpenAiProvider(new QueueHttpTransport(new HttpResponse(200, $response)), 'fixture-key');

        try {
            $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], []), maxOutputTokens: 512, diagnostics: $diagnostics));
            self::fail('Expected an incomplete provider response.');
        } catch (AiProviderException $exception) {
            self::assertSame('INCOMPLETE_RESPONSE', $exception->failureCode);
            self::assertTrue($exception->requestAttempted);
        }

        self::assertSame(200, $diagnostics->httpStatus());
        self::assertSame('incomplete', $diagnostics->providerStatus());
        self::assertSame('max_output_tokens', $diagnostics->incompleteReason());
        self::assertSame(512, $diagnostics->outputTokens());
        self::assertTrue($diagnostics->requestAttempted());
        self::assertNotNull($diagnostics->elapsedMilliseconds());
    }

    public function testProviderPropagatesMaximumTimeoutAndRejectsOutOfRangeLocally(): void
    {
        $transport = new QueueHttpTransport(new HttpResponse(200, json_encode(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"observations":[],"unknowns":[]}']]]]], JSON_THROW_ON_ERROR)));
        $provider = new OpenAiProvider($transport, 'fixture-key');
        $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], []), timeoutSeconds: 180));
        self::assertSame(180, $transport->calls[0]['timeout']);

        try {
            $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], []), timeoutSeconds: 181));
            self::fail('Expected invalid timeout rejection.');
        } catch (AiProviderException $exception) {
            self::assertSame('INVALID_TIMEOUT', $exception->failureCode);
            self::assertFalse($exception->requestAttempted);
        }
        self::assertCount(1, $transport->calls);
    }

    public function testDefaultTimeoutRemainsBackwardCompatible(): void
    {
        $transport = new QueueHttpTransport(new HttpResponse(200, json_encode([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"observations":[],"unknowns":[]}']]]],
        ], JSON_THROW_ON_ERROR)));
        (new OpenAiProvider($transport, 'fixture-key'))->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], [])));

        self::assertSame(AiRequest::DEFAULT_TIMEOUT_SECONDS, $transport->calls[0]['timeout']);
        self::assertSame(30, $transport->calls[0]['timeout']);
    }

    public function testTransportFailureDiagnosticsDoNotExposeRawProviderDetails(): void
    {
        $diagnostics = new AiExecutionDiagnostics();
        $provider = new OpenAiProvider(new QueueHttpTransport(new AiProviderException('TIMEOUT', true)), 'fixture-secret');

        try {
            $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], []), diagnostics: $diagnostics));
            self::fail('Expected mocked transport failure.');
        } catch (AiProviderException $exception) {
            self::assertSame('TIMEOUT', $exception->failureCode);
            self::assertStringNotContainsString('fixture-secret', $exception->getMessage());
        }

        self::assertTrue($diagnostics->requestAttempted());
        self::assertNull($diagnostics->httpStatus());
        self::assertNotNull($diagnostics->elapsedMilliseconds());
    }

    public function testProviderRejectsOversizedRequestBeforeTransport(): void
    {
        $transport = new QueueHttpTransport(new HttpResponse(200, '{}'));
        $provider = new OpenAiProvider($transport, 'fixture-key');
        try {
            $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, str_repeat('x', 500), [], [], [], []), 128, 99));
            self::fail('Expected request size validation failure.');
        } catch (AiProviderException $exception) {
            self::assertSame('REQUEST_LIMIT', $exception->failureCode);
            self::assertFalse($exception->requestAttempted);
        }
        self::assertSame([], $transport->calls);
    }

    public function testProviderRejectsOutputLimitBelowResponsesApiMinimumBeforeTransport(): void
    {
        $transport = new QueueHttpTransport(new HttpResponse(200, '{}'));
        $provider = new OpenAiProvider($transport, 'fixture-key');

        try {
            $provider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], []), maxOutputTokens: 15));
            self::fail('Expected local output token validation failure.');
        } catch (AiProviderException $exception) {
            self::assertSame('INVALID_OUTPUT_LIMIT', $exception->failureCode);
            self::assertFalse($exception->requestAttempted);
        }

        self::assertSame([], $transport->calls);
    }

    public function testTimeoutAndOversizedProviderResponsesAreBoundedFailures(): void
    {
        $timeoutProvider = new OpenAiProvider(new QueueHttpTransport(new AiProviderException('TIMEOUT')), 'fixture-key');
        try {
            $timeoutProvider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], [])));
            self::fail('Expected timeout to propagate as a safe provider failure.');
        } catch (AiProviderException $exception) {
            self::assertSame('TIMEOUT', $exception->failureCode);
        }

        $oversizedProvider = new OpenAiProvider(new QueueHttpTransport(new HttpResponse(200, str_repeat('x', 1048577))), 'fixture-key');
        try {
            $oversizedProvider->interpret(new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{}', [], [], [], [])));
            self::fail('Expected oversized response rejection.');
        } catch (AiProviderException $exception) {
            self::assertSame('RESPONSE_LIMIT', $exception->failureCode);
        }
    }
}
