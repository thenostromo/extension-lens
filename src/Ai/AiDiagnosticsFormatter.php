<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Formats opt-in, source-free execution details for stderr, never for a report. */
final class AiDiagnosticsFormatter
{
    public function format(AiAnalysisResult $result, AiContextLimits $limits, int $timeoutSeconds): string
    {
        $execution = $result->diagnostics;
        $context = $result->context;
        $model = preg_replace('/[^A-Za-z0-9._:-]/', '?', $result->model) ?? '[invalid]';
        $lines = [
            'AI diagnostics (stderr; not part of the JSON report):',
            'model=' . $model,
            'status=' . $result->status,
            'context_mode=' . ($context?->mode->value ?? 'unavailable'),
            'context_bytes=' . ($context?->byteSize() ?? 0),
            'selected_facts=' . ($context === null ? 0 : count($context->factIds)),
            'selected_excerpts=' . ($context === null ? 0 : count($context->selectedFiles)),
            'max_excerpt_bytes=' . $limits->maxExcerptBytes,
            'max_excerpts=' . $limits->maxExcerpts,
            'max_context_bytes=' . $limits->maxRequestBytes,
            'max_provider_request_bytes=' . $limits->maxProviderRequestBytes,
            'max_output_tokens=' . $limits->maxOutputTokens,
            'timeout_seconds=' . $timeoutSeconds,
            'request_attempted=' . (($execution?->requestAttempted() ?? $result->providerRequestAttempted) ? 'yes' : 'no'),
            'http_status=' . ($execution?->httpStatus() === null ? 'unavailable' : $execution->httpStatus()),
            'provider_status=' . ($execution?->providerStatus() ?? 'unavailable'),
            'incomplete_reason=' . ($execution?->incompleteReason() ?? 'unavailable'),
            'input_tokens=' . ($execution?->inputTokens() === null ? 'unavailable' : $execution->inputTokens()),
            'output_tokens=' . ($execution?->outputTokens() === null ? 'unavailable' : $execution->outputTokens()),
            'total_tokens=' . ($execution?->totalTokens() === null ? 'unavailable' : $execution->totalTokens()),
            'elapsed_ms=' . ($execution?->elapsedMilliseconds() === null ? 'unavailable' : $execution->elapsedMilliseconds()),
        ];
        if ($result->errorCode !== null && preg_match('/^[A-Z0-9_]{1,64}$/', $result->errorCode) === 1) {
            $lines[] = 'error_code=' . $result->errorCode;
        }

        return implode(PHP_EOL, $lines);
    }
}
