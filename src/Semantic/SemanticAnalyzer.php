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
        if ($input->upstreamStatus === 'NOT_ANALYZED') {
            return new SemanticAnalysisResult('NOT_ANALYZED', [], [], $input->limitations, false);
        }
        $capabilities = $input->capabilities;
        $relationships = $input->relationships;
        usort($capabilities, static fn (array $a, array $b): int => strcmp($a['id'], $b['id']));
        usort($relationships, static fn (array $a, array $b): int => strcmp($a['id'], $b['id']));
        $limitReached = $input->limitReached || count($capabilities) > $this->maxCapabilities || count($relationships) > $this->maxRelationships;
        $capabilities = array_slice($capabilities, 0, $this->maxCapabilities);
        $relationships = array_slice($relationships, 0, $this->maxRelationships);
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
        $limitations = $input->limitations;
        if ($limitReached) {
            $limitations[] = 'A source or semantic output limit was reached; the result is bounded and partial.';
        }
        $partial = $input->upstreamStatus === 'PARTIAL' || $limitReached;

        return new SemanticAnalysisResult($partial ? 'PARTIAL' : 'COMPLETE', $capabilities, $relationships, array_values(array_unique($limitations)), $limitReached);
    }
}
