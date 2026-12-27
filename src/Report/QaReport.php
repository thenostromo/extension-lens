<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Qa\QaGenerationResult;
use ExtensionLens\Qa\QaScenario;
use JsonException;
use LogicException;

/** Draft contract 7 wrapper preserving its complete validated v4, v5, or v6 input. */
final readonly class QaReport
{
    /** @param array<string, mixed> $upstreamReport */
    public function __construct(private array $upstreamReport, private QaGenerationResult $qa)
    {
        $this->validate();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $analysis = is_array($this->upstreamReport['analysis'] ?? null) ? $this->upstreamReport['analysis'] : [];
        $upstreamStatus = $analysis['upstream_status'] ?? $analysis['status'] ?? 'NOT_ANALYZED';
        $overallUpstreamStatus = $analysis['status'] ?? 'NOT_ANALYZED';
        $aiStatus = $this->upstreamReport['ai']['status'] ?? null;
        return [
            'schema_version' => '7.0.0',
            'product' => 'ExtensionLens',
            'target' => $this->upstreamReport['target'] ?? '',
            'analysis' => [
                'stage' => 'QA_SCENARIO_GENERATION',
                'status' => $upstreamStatus === 'NOT_ANALYZED' ? 'NOT_ANALYZED' : (($overallUpstreamStatus === 'PARTIAL' || $this->qa->status === 'PARTIAL') ? 'PARTIAL' : 'COMPLETE'),
                'upstream_status' => $upstreamStatus,
                'ai_status' => $aiStatus,
                'message' => 'QA records are deterministic manual recommendations; no scenario was executed.',
            ],
            'qa' => $this->qa->toArray(),
            'upstream_report' => $this->upstreamReport,
        ];
    }

    private function validate(): void
    {
        $factMap = [];
        foreach (is_array($this->upstreamReport['facts'] ?? null) ? $this->upstreamReport['facts'] : [] as $fact) {
            if (is_array($fact) && is_string($fact['id'] ?? null)) {
                $factMap[$fact['id']] = $fact;
            }
        }
        $evidenceMap = [];
        foreach (is_array($this->upstreamReport['evidence'] ?? null) ? $this->upstreamReport['evidence'] : [] as $evidence) {
            if (is_array($evidence) && is_string($evidence['id'] ?? null)) {
                $evidenceMap[$evidence['id']] = $evidence;
            }
        }
        $unresolved = [];
        foreach (is_array($this->upstreamReport['unresolved'] ?? null) ? $this->upstreamReport['unresolved'] : [] as $position => $record) {
            if (is_array($record)) {
                $unresolved[$this->unresolvedLocator($position, $record)] = $record;
            }
        }
        $scenarioIds = [];
        foreach ($this->qa->scenarios as $scenario) {
            if (isset($scenarioIds[$scenario->id])) {
                throw new LogicException('QA scenario identifiers must be unique.');
            }
            $scenarioIds[$scenario->id] = true;
            if ($scenario->factIds === [] && $scenario->unresolvedReferences === []) {
                throw new LogicException('QA scenarios require direct facts or an unresolved record reference.');
            }
            $scenarioEvidence = [];
            foreach ($scenario->evidence as $reference) {
                $item = $evidenceMap[$reference['evidence_id']] ?? null;
                if (!is_array($item) || $item['path'] !== $reference['path'] || $item['start_line'] !== $reference['start_line'] || $item['end_line'] !== $reference['end_line']) {
                    throw new LogicException('QA evidence locations must match the validated upstream evidence records.');
                }
                $scenarioEvidence[$reference['evidence_id']] = true;
            }
            foreach ($scenario->factIds as $factId) {
                $fact = $factMap[$factId] ?? null;
                if (!is_array($fact) || !isset($scenarioEvidence[$fact['evidence_id'] ?? ''])) {
                    throw new LogicException('Every QA fact reference must resolve to included upstream evidence.');
                }
            }
            foreach ($scenario->unresolvedReferences as $reference) {
                $record = $unresolved[$reference['locator']] ?? null;
                if (!is_array($record) || $record['path'] !== $reference['path'] || $record['line'] !== $reference['line'] || $record['kind'] !== $reference['kind']) {
                    throw new LogicException('QA unresolved references must resolve to an upstream unresolved record.');
                }
            }
        }
        if ($this->qa->status === 'NOT_ANALYZED' && $this->qa->scenarios !== []) {
            throw new LogicException('NOT_ANALYZED QA output cannot contain scenarios.');
        }
    }

    /** @param array<string, mixed> $record */
    private function unresolvedLocator(int|string $position, array $record): string
    {
        try {
            $encoded = json_encode([$position, $record], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new LogicException('Cannot create a stable unresolved locator.', 0, $exception);
        }
        return 'unresolved-' . substr(hash('sha256', $encoded), 0, 24);
    }
}
