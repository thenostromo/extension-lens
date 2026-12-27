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
    ) {
    }

    /** @return array{status: string, provider: string, model: string, context_coverage: array{mode: ?string, context_bytes: int, selected_files: list<array{path: string, start_line: int, end_line: int, evidence_id: string, bytes: int}>, fact_count: int, evidence_count: int, limitations: list<string>}, observations: list<array{id: string, category: string, title: string, description: string, supporting_fact_ids: list<string>, source_evidence_ids: list<string>, limitations: list<string>}>, unknowns: list<array{id: string, question: string, reason: string, supporting_fact_ids: list<string>, source_evidence_ids: list<string>}>, limitations: list<string>, error_code: ?string, transmission: array{authorized: bool, attempted: bool}} */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'provider' => $this->provider,
            'model' => $this->model,
            'context_coverage' => $this->context === null ? ['mode' => null, 'context_bytes' => 0, 'selected_files' => [], 'fact_count' => 0, 'evidence_count' => 0, 'limitations' => []] : $this->context->preview(),
            'observations' => $this->response === null ? [] : array_map(static fn (AiObservation $item): array => $item->toArray(), $this->response->observations),
            'unknowns' => $this->response === null ? [] : array_map(static fn (AiUnknown $item): array => $item->toArray(), $this->response->unknowns),
            'limitations' => array_values(array_unique([...$this->limitations, ...($this->context === null ? [] : $this->context->limitations)])),
            'error_code' => $this->errorCode,
            'transmission' => ['authorized' => $this->transmissionAuthorized, 'attempted' => $this->providerRequestAttempted],
        ];
    }
}
