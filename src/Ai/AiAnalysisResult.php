<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** AI-only report section; direct and deterministic upstream records remain separate. */
final readonly class AiAnalysisResult
{
    /** @param list<string> $limitations */
    public function __construct(
        public string $status,
        public string $provider,
        public string $model,
        public ?AiContext $context,
        public ?AiResponse $response,
        public ?string $errorCode,
        public array $limitations,
        public bool $transmissionAuthorized,
        public bool $providerRequestAttempted,
        public bool $inspectablePreview = false,
        public ?AiExecutionDiagnostics $diagnostics = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'provider' => $this->provider,
            'model' => $this->model,
            'context_coverage' => $this->context === null ? ['mode' => null, 'context_bytes' => 0, 'context_sha256' => hash('sha256', ''), 'truncated' => false, 'selected_files' => [], 'selected_fact_ids' => [], 'fact_count' => 0, 'evidence_count' => 0, 'limitations' => []] : $this->context->preview(),
            'preview_context' => $this->inspectablePreview && $this->context !== null ? $this->context->inspectablePreview() : null,
            'observations' => $this->response === null ? [] : array_map(static fn (AiObservation $item): array => $item->toArray(), $this->response->observations),
            'unknowns' => $this->response === null ? [] : array_map(static fn (AiUnknown $item): array => $item->toArray(), $this->response->unknowns),
            'limitations' => array_values(array_unique([...$this->limitations, ...($this->context === null ? [] : $this->context->limitations)])),
            'error_code' => $this->errorCode,
            'transmission' => ['authorized' => $this->transmissionAuthorized, 'attempted' => $this->providerRequestAttempted],
        ];
    }
}
