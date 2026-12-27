<?php

declare(strict_types=1);

namespace ExtensionLens\Semantic;

use LogicException;

/** Enforces semantic cross-record and status invariants independently of JSON Schema. */
final class SemanticIntegrityValidator
{
    /**
     * @param list<string> $directFactIds Facts actually included in the containing report.
     * @param string $upstreamStatus Status of the corresponding v4 report projection.
     *
     * @throws LogicException If semantic records, fact links, limits, or statuses disagree.
     */
    public function validate(SemanticAnalysisResult $result, array $directFactIds, string $upstreamStatus): void
    {
        if (!in_array($upstreamStatus, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)
            || !in_array($result->status, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)) {
            throw new LogicException('Semantic or upstream status is invalid.');
        }
        if ($upstreamStatus === 'NOT_ANALYZED' && $result->status !== 'NOT_ANALYZED') {
            throw new LogicException('Semantic status cannot claim analysis when upstream analysis was not performed.');
        }
        if ($upstreamStatus === 'PARTIAL' && $result->status === 'COMPLETE') {
            throw new LogicException('Semantic status cannot be complete when upstream analysis is partial.');
        }
        if ($result->limitReached && $result->status !== 'PARTIAL') {
            throw new LogicException('A reached semantic output limit requires PARTIAL status.');
        }
        if ($result->status === 'NOT_ANALYZED' && ($result->capabilities !== [] || $result->relationships !== [])) {
            throw new LogicException('NOT_ANALYZED semantic results cannot contain claims or reached limits.');
        }

        $knownFacts = array_fill_keys($directFactIds, true);
        $seen = [];
        foreach ([...$result->capabilities, ...$result->relationships] as $record) {
            if ($record['supporting_fact_ids'] === []) {
                throw new LogicException('Semantic observations require supporting direct facts.');
            }
            if (isset($seen[$record['id']])) {
                throw new LogicException('Semantic observation identifiers must be unique.');
            }
            $seen[$record['id']] = true;
            foreach ($record['supporting_fact_ids'] as $factId) {
                if (!isset($knownFacts[$factId])) {
                    throw new LogicException('Semantic observation references a fact absent from the containing report.');
                }
            }
        }
        $coverage = $result->toArray()['coverage'];
        if ($coverage['capabilities'] !== count($result->capabilities) || $coverage['relationships'] !== count($result->relationships)) {
            throw new LogicException('Semantic coverage counts do not match emitted records.');
        }
    }
}
