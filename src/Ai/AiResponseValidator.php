<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Checks AI citations against exactly the IDs that the local context builder supplied. */
final class AiResponseValidator
{
    /** @throws AiProviderException If response content is oversized, unsupported, or cites unavailable evidence. */
    public function validate(AiResponse $response, AiContext $context): AiResponse
    {
        if (count($response->observations) > 100 || count($response->unknowns) > 100) {
            throw new AiProviderException('RESPONSE_LIMIT');
        }
        $facts = array_fill_keys($context->factIds, true);
        $evidence = array_fill_keys($context->evidenceIds, true);
        $ids = [];
        foreach ($response->observations as $observation) {
            if (!preg_match('/^ai-[a-f0-9]{40}$/', $observation->id) || isset($ids[$observation->id])
                || !in_array($observation->category, ['PURPOSE', 'FUNCTIONAL_AREA', 'WORKFLOW', 'BUSINESS_CONDITION', 'COMPONENT_INTERACTION', 'DATA_READ_WRITE', 'EXTERNAL_INTEGRATION', 'CONFIGURATION_DEPENDENCY'], true)
                || trim($observation->title) === '' || strlen($observation->title) > 160 || trim($observation->description) === '' || strlen($observation->description) > 2000
                || ($observation->factIds === [] && $observation->evidenceIds === []) || count($observation->limitations) > 20
                || count(array_unique($observation->factIds)) !== count($observation->factIds)
                || count(array_unique($observation->evidenceIds)) !== count($observation->evidenceIds)
                || count(array_filter($observation->limitations, static fn (string $item): bool => strlen($item) > 500)) > 0) {
                throw new AiProviderException('INVALID_INTERPRETATION');
            }
            $ids[$observation->id] = true;
            $this->checkReferences($observation->factIds, $facts);
            $this->checkReferences($observation->evidenceIds, $evidence);
        }
        foreach ($response->unknowns as $unknown) {
            if (!preg_match('/^unknown-[a-f0-9]{40}$/', $unknown->id) || isset($ids[$unknown->id])
                || trim($unknown->question) === '' || strlen($unknown->question) > 500 || trim($unknown->reason) === '' || strlen($unknown->reason) > 1000
                || count(array_unique($unknown->factIds)) !== count($unknown->factIds)
                || count(array_unique($unknown->evidenceIds)) !== count($unknown->evidenceIds)) {
                throw new AiProviderException('INVALID_INTERPRETATION');
            }
            $ids[$unknown->id] = true;
            $this->checkReferences($unknown->factIds, $facts);
            $this->checkReferences($unknown->evidenceIds, $evidence);
        }
        return $response;
    }

    /**
     * @param list<string> $references
     * @param array<string, true> $known
     */
    private function checkReferences(array $references, array $known): void
    {
        foreach ($references as $reference) {
            if (!isset($known[$reference])) {
                throw new AiProviderException('FABRICATED_EVIDENCE_REFERENCE');
            }
        }
    }
}
