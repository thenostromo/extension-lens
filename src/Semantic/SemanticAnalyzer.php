<?php

declare(strict_types=1);

namespace ExtensionLens\Semantic;

use LogicException;

/** Applies bounded, platform-neutral validation and deterministic ordering to semantic candidates. */
final readonly class SemanticAnalyzer
{
    public function __construct(private int $maxCapabilities = 500, private int $maxRelationships = 1000)
    {
        if ($maxCapabilities < 1 || $maxRelationships < 1) {
            throw new \InvalidArgumentException('Semantic result limits must be positive.');
        }
    }

    public function analyze(SemanticInput $input): SemanticAnalysisResult
    {
        if (!in_array($input->upstreamStatus, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)) {
            throw new LogicException('Semantic input has an invalid upstream status.');
        }
        if ($input->upstreamStatus === 'NOT_ANALYZED') {
            if ($input->capabilities !== [] || $input->relationships !== [] || $input->limitReached) {
                throw new LogicException('NOT_ANALYZED semantic input cannot contain claims or reached limits.');
            }
            $result = new SemanticAnalysisResult('NOT_ANALYZED', [], [], $input->limitations, false);
            (new SemanticIntegrityValidator())->validate($result, $input->directFactIds, $input->upstreamStatus);

            return $result;
        }
        $capabilities = $input->capabilities;
        $relationships = $input->relationships;
        usort($capabilities, static fn (array $a, array $b): int => strcmp($a['id'], $b['id']));
        usort($relationships, static fn (array $a, array $b): int => strcmp($a['id'], $b['id']));
        $knownFacts = array_fill_keys($input->directFactIds, true);
        $seen = [];
        foreach ([...$capabilities, ...$relationships] as $record) {
            if ($record['supporting_fact_ids'] === []) {
                throw new LogicException('Semantic observations require supporting direct facts.');
            }
            if (isset($seen[$record['id']])) {
                throw new LogicException('Semantic observation identifiers must be unique.');
            }
            $seen[$record['id']] = true;
            foreach ($record['supporting_fact_ids'] as $factId) {
                if (!isset($knownFacts[$factId])) {
                    throw new LogicException('Semantic observation references a missing direct fact.');
                }
            }
        }
        $limitReached = $input->limitReached || count($capabilities) > $this->maxCapabilities || count($relationships) > $this->maxRelationships;
        $capabilities = array_slice($capabilities, 0, $this->maxCapabilities);
        $relationships = array_slice($relationships, 0, $this->maxRelationships);
        $limitations = $input->limitations;
        if ($limitReached) {
            $limitations[] = 'A source or semantic output limit was reached; the result is bounded and partial.';
        }
        $partial = $input->upstreamStatus === 'PARTIAL' || $limitReached;

        $result = new SemanticAnalysisResult($partial ? 'PARTIAL' : 'COMPLETE', $capabilities, $relationships, array_values(array_unique($limitations)), $limitReached);
        (new SemanticIntegrityValidator())->validate($result, $input->directFactIds, $input->upstreamStatus);

        return $result;
    }
}
