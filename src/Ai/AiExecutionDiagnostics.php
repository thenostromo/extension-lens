<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/**
 * Safe execution metadata collected for opt-in CLI diagnostics.
 *
 * This object is intentionally excluded from AiAnalysisResult::toArray() so
 * timeout and provider observations do not alter the frozen v6 report shape.
 */
final class AiExecutionDiagnostics
{
    private bool $requestAttempted = false;
    private ?int $httpStatus = null;
    private ?string $providerStatus = null;
    private ?string $incompleteReason = null;
    private ?int $inputTokens = null;
    private ?int $outputTokens = null;
    private ?int $totalTokens = null;
    private ?int $elapsedMilliseconds = null;

    public function recordTransportFailure(bool $requestAttempted): void
    {
        $this->requestAttempted = $requestAttempted;
    }

    /** @param array<string, mixed>|null $usage */
    public function recordHttpResponse(int $httpStatus, ?string $providerStatus, ?string $incompleteReason, ?array $usage): void
    {
        $this->requestAttempted = true;
        $this->httpStatus = $httpStatus;
        $this->providerStatus = in_array($providerStatus, ['queued', 'in_progress', 'completed', 'incomplete', 'failed', 'cancelled'], true)
            ? $providerStatus
            : null;
        $this->incompleteReason = in_array($incompleteReason, ['max_output_tokens', 'content_filter'], true)
            ? $incompleteReason
            : null;
        $this->inputTokens = $this->usageValue($usage, 'input_tokens');
        $this->outputTokens = $this->usageValue($usage, 'output_tokens');
        $this->totalTokens = $this->usageValue($usage, 'total_tokens');
    }

    public function recordElapsedMilliseconds(int $elapsedMilliseconds): void
    {
        $this->elapsedMilliseconds = max(0, $elapsedMilliseconds);
    }

    public function requestAttempted(): bool
    {
        return $this->requestAttempted;
    }

    public function httpStatus(): ?int
    {
        return $this->httpStatus;
    }

    public function providerStatus(): ?string
    {
        return $this->providerStatus;
    }

    public function incompleteReason(): ?string
    {
        return $this->incompleteReason;
    }

    public function inputTokens(): ?int
    {
        return $this->inputTokens;
    }

    public function outputTokens(): ?int
    {
        return $this->outputTokens;
    }

    public function totalTokens(): ?int
    {
        return $this->totalTokens;
    }

    public function elapsedMilliseconds(): ?int
    {
        return $this->elapsedMilliseconds;
    }

    /** @param array<string, mixed>|null $usage */
    private function usageValue(?array $usage, string $key): ?int
    {
        $value = $usage[$key] ?? null;

        return is_int($value) && $value >= 0 ? $value : null;
    }
}
