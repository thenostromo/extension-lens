<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

use JsonException;

/** Decodes the provider's strict JSON shape and assigns stable local record IDs. */
final class AiResponseDecoder
{
    private const CATEGORIES = ['PURPOSE', 'FUNCTIONAL_AREA', 'WORKFLOW', 'BUSINESS_CONDITION', 'COMPONENT_INTERACTION', 'DATA_READ_WRITE', 'EXTERNAL_INTEGRATION', 'CONFIGURATION_DEPENDENCY'];

    /** @throws AiProviderException */
    public function decode(string $json): AiResponse
    {
        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AiProviderException('MALFORMED_RESPONSE');
        }
        if (!is_array($data) || array_diff(array_keys($data), ['observations', 'unknowns']) !== [] || !isset($data['observations'], $data['unknowns']) || !is_array($data['observations']) || !array_is_list($data['observations']) || !is_array($data['unknowns']) || !array_is_list($data['unknowns'])) {
            throw new AiProviderException('MALFORMED_RESPONSE');
        }
        if (count($data['observations']) > 100 || count($data['unknowns']) > 100) {
            throw new AiProviderException('RESPONSE_LIMIT');
        }
        $observations = [];
        foreach ($data['observations'] as $item) {
            if (!is_array($item) || array_diff(array_keys($item), ['category', 'title', 'description', 'supporting_fact_ids', 'source_evidence_ids', 'limitations']) !== []
                || !is_string($item['category'] ?? null) || !in_array($item['category'], self::CATEGORIES, true)
                || !is_string($item['title'] ?? null) || !is_string($item['description'] ?? null)
                || !$this->stringList($item['supporting_fact_ids'] ?? null) || !$this->stringList($item['source_evidence_ids'] ?? null)
                || !$this->stringList($item['limitations'] ?? null)) {
                throw new AiProviderException('MALFORMED_RESPONSE');
            }
            $seed = implode("\0", [$item['category'], $item['title'], $item['description'], ...$item['supporting_fact_ids'], ...$item['source_evidence_ids']]);
            $observations[] = new AiObservation('ai-' . substr(hash('sha256', $seed), 0, 40), $item['category'], $item['title'], $item['description'], $item['supporting_fact_ids'], $item['source_evidence_ids'], $item['limitations']);
        }
        $unknowns = [];
        foreach ($data['unknowns'] as $item) {
            if (!is_array($item) || array_diff(array_keys($item), ['question', 'reason', 'supporting_fact_ids', 'source_evidence_ids']) !== []
                || !is_string($item['question'] ?? null) || !is_string($item['reason'] ?? null)
                || !$this->stringList($item['supporting_fact_ids'] ?? null) || !$this->stringList($item['source_evidence_ids'] ?? null)) {
                throw new AiProviderException('MALFORMED_RESPONSE');
            }
            $seed = implode("\0", [$item['question'], $item['reason'], ...$item['supporting_fact_ids'], ...$item['source_evidence_ids']]);
            $unknowns[] = new AiUnknown('unknown-' . substr(hash('sha256', $seed), 0, 40), $item['question'], $item['reason'], $item['supporting_fact_ids'], $item['source_evidence_ids']);
        }
        return new AiResponse($observations, $unknowns);
    }

    private function stringList(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > 100) {
            return false;
        }
        foreach ($value as $item) {
            if (!is_string($item) || strlen($item) > 500) {
                return false;
            }
        }
        return true;
    }
}
