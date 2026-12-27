<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Sanitized, bounded request context and its local selection audit data. */
final readonly class AiContext
{
    /**
     * @param list<array{excerpt_id: string, original_evidence_id: string, path: string, original_start_line: int, original_end_line: int, selected_start_line: int, selected_end_line: int, redacted: bool, truncated: bool, bytes: int}> $selectedFiles
     * @param list<string> $factIds
     * @param list<string> $evidenceIds
     * @param list<string> $limitations
     */
    public function __construct(
        public AiContextMode $mode,
        public string $json,
        public array $selectedFiles,
        public array $factIds,
        public array $evidenceIds,
        public array $limitations,
        public ?AiContextLimits $limits = null,
    ) {
    }

    public function byteSize(): int
    {
        return strlen($this->json);
    }

    public function digest(): string
    {
        return hash('sha256', $this->json);
    }

    public function hasUsefulContent(): bool
    {
        $payload = json_decode($this->json, true);
        return is_array($payload) && (($payload['direct_facts'] ?? []) !== [] || ($payload['deterministic_semantic']['capabilities'] ?? []) !== [] || ($payload['deterministic_semantic']['relationships'] ?? []) !== []);
    }

    public function isTruncated(): bool
    {
        foreach ($this->limitations as $limitation) {
            if (str_contains($limitation, 'truncated') || str_contains($limitation, 'omitted to stay within')) {
                return true;
            }
        }
        return false;
    }

    /** @return array{context: array<string, mixed>, context_json: string, sha256: string, context_bytes: int, truncated: bool, selected_fact_ids: list<string>, selected_excerpts: list<array{excerpt_id: string, original_evidence_id: string, path: string, original_start_line: int, original_end_line: int, selected_start_line: int, selected_end_line: int, redacted: bool, truncated: bool, bytes: int}>, omitted_context: list<string>, limits: array{max_context_bytes: int, max_provider_request_bytes: int, max_output_tokens: int, max_excerpt_bytes: int, max_excerpts: int}} */
    public function inspectablePreview(): array
    {
        $limits = $this->limits ?? new AiContextLimits();
        /** @var array<string, mixed> $payload */
        $payload = json_decode($this->json, true, 64, JSON_THROW_ON_ERROR);

        return [
            'context' => $payload,
            'context_json' => $this->json,
            'sha256' => $this->digest(),
            'context_bytes' => $this->byteSize(),
            'truncated' => $this->isTruncated(),
            'selected_fact_ids' => $this->factIds,
            'selected_excerpts' => $this->selectedFiles,
            'omitted_context' => $this->limitations,
            'limits' => ['max_context_bytes' => $limits->maxRequestBytes, 'max_provider_request_bytes' => $limits->maxProviderRequestBytes, 'max_output_tokens' => $limits->maxOutputTokens, 'max_excerpt_bytes' => $limits->maxExcerptBytes, 'max_excerpts' => $limits->maxExcerpts],
        ];
    }

    /** @return array<string, mixed> */
    public function preview(): array
    {
        return [
            'mode' => $this->mode->value,
            'context_bytes' => $this->byteSize(),
            'context_sha256' => $this->digest(),
            'truncated' => $this->isTruncated(),
            'selected_files' => $this->selectedFiles,
            'selected_fact_ids' => $this->factIds,
            'fact_count' => count($this->factIds),
            'evidence_count' => count($this->evidenceIds),
            'limitations' => $this->limitations,
        ];
    }
}
