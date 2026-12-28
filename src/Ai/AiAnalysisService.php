<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

use ExtensionLens\Source\SourceIndex;
use InvalidArgumentException;
use Throwable;

/** Orchestrates context selection, one provider call, and strict response validation. */
final readonly class AiAnalysisService
{
    public function __construct(private AiContextBuilder $contextBuilder = new AiContextBuilder(new AiContextLimits(maxRequestBytes: 24576)), private AiResponseValidator $responseValidator = new AiResponseValidator())
    {
    }

    /** @param array<string, mixed> $v5Report */
    public function preview(array $v5Report, ?SourceIndex $sourceIndex, AiContextMode $mode, string $provider, string $model, int $maxRequestBytes = 32768, bool $inspectable = false): AiAnalysisResult
    {
        $context = $this->contextBuilder->build($v5Report, $sourceIndex, $mode);
        return new AiAnalysisResult('PREVIEW', $provider, $model, $context, null, null, ['Preview only; no provider request was made.'], false, false, $inspectable);
    }

    /** @param array<string, mixed> $v5Report */
    public function analyze(array $v5Report, ?SourceIndex $sourceIndex, AiContextMode $mode, string $model, ?AiProviderInterface $provider, bool $transmissionAuthorized = false, int $maxRequestBytes = 32768, string $providerName = 'openai', int $maxOutputTokens = 2048, int $timeoutSeconds = AiRequest::DEFAULT_TIMEOUT_SECONDS): AiAnalysisResult
    {
        if (!$transmissionAuthorized) {
            throw new InvalidArgumentException('AI transmission requires explicit caller authorization.');
        }
        if (($v5Report['analysis']['status'] ?? null) === 'NOT_ANALYZED') {
            return new AiAnalysisResult('NOT_ANALYZED', $provider?->name() ?? $providerName, $model, null, null, null, ['No upstream analysis was available.'], true, false);
        }
        $context = $this->contextBuilder->build($v5Report, $sourceIndex, $mode);
        if (!$context->hasUsefulContent()) {
            return new AiAnalysisResult('NOT_ANALYZED', $provider?->name() ?? $providerName, $model, $context, null, null, ['No useful context remained after local validation and sensitive-data filtering.'], true, false);
        }
        if ($provider === null) {
            throw new InvalidArgumentException('A configured AI provider is required for analyzed input.');
        }
        $diagnostics = new AiExecutionDiagnostics();
        try {
            $response = $provider->interpret(new AiRequest($model, $context, $maxRequestBytes, $maxOutputTokens, $timeoutSeconds, $diagnostics));
            $response = $this->responseValidator->validate($response, $context);
        } catch (AiProviderException $exception) {
            return new AiAnalysisResult('FAILED', $provider->name(), $model, $context, null, $exception->failureCode, ['AI interpretation failed; upstream findings were preserved.'], true, $exception->requestAttempted, false, $diagnostics);
        } catch (Throwable) {
            return new AiAnalysisResult('FAILED', $provider->name(), $model, $context, null, 'PROVIDER_ERROR', ['AI interpretation failed; upstream findings were preserved.'], true, true, false, $diagnostics);
        }
        $status = (($v5Report['analysis']['status'] ?? null) === 'PARTIAL' || $context->isTruncated()) ? 'PARTIAL' : 'COMPLETE';
        return new AiAnalysisResult($status, $provider->name(), $model, $context, $response, null, [], true, true, false, $diagnostics);
    }
}
