<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiContext;
use ExtensionLens\Ai\AiContextMode;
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
        $response = json_encode(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $output]]]]], JSON_THROW_ON_ERROR);
        $transport = new QueueHttpTransport(new HttpResponse(200, $response));
        $provider = new OpenAiProvider($transport, 'sk-test-secret-do-not-copy');
        $request = new AiRequest('fixture-model', new AiContext(AiContextMode::FactsOnly, '{"facts":[]}', [], [$factId], [], []), maxOutputTokens: 512);

        $parsed = $provider->interpret($request);
        self::assertCount(1, $parsed->observations);
        self::assertSame('https://api.openai.com/v1/responses', $transport->calls[0]['url']);
        self::assertStringNotContainsString('sk-test-secret-do-not-copy', $transport->calls[0]['body']);
        $payload = json_decode($transport->calls[0]['body'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(512, $payload['max_output_tokens']);
        self::assertFalse($payload['store']);
        self::assertSame([], $payload['tools']);
        self::assertSame('json_schema', $payload['text']['format']['type']);
        self::assertSame(30, $transport->calls[0]['timeout']);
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
