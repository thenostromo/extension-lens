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
            'schema_version' => '7.0.1',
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
        $analysis = is_array($this->upstreamReport['analysis'] ?? null) ? $this->upstreamReport['analysis'] : [];
        $upstreamStatus = $analysis['upstream_status'] ?? $analysis['status'] ?? null;
        $overallUpstreamStatus = $analysis['status'] ?? null;
        if (!in_array($upstreamStatus, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)
            || !in_array($overallUpstreamStatus, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)) {
            throw new LogicException('QA wrapping requires a valid upstream analysis status.');
        }
        if (!in_array($this->qa->status, ['COMPLETE', 'PARTIAL', 'NOT_ANALYZED'], true)) {
            throw new LogicException('QA status must use the draft v7 status model.');
        }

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
            $this->validateScenarioShape($scenario);
            if (isset($scenarioIds[$scenario->id])) {
                throw new LogicException('QA scenario identifiers must be unique.');
            }
            $scenarioIds[$scenario->id] = true;
            if ($scenario->factIds === [] && $scenario->unresolvedReferences === []) {
                throw new LogicException('QA scenarios require direct facts or an unresolved record reference.');
            }
            $factIds = [];
            foreach ($scenario->factIds as $factId) {
                if (isset($factIds[$factId])) {
                    throw new LogicException('QA fact references must be unique within a scenario.');
                }
                $factIds[$factId] = true;
                if (!isset($factMap[$factId])) {
                    throw new LogicException('QA fact references must resolve to the upstream report.');
                }
            }
            $scenarioEvidence = [];
            foreach ($scenario->evidence as $reference) {
                if (isset($scenarioEvidence[$reference['evidence_id']])) {
                    throw new LogicException('QA evidence references must be unique within a scenario.');
                }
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
                $expectedEvidenceId = $fact['evidence_id'] ?? null;
                if (!is_string($expectedEvidenceId) || !isset($scenarioEvidence[$expectedEvidenceId])) {
                    throw new LogicException('QA evidence must belong to a fact referenced by the same scenario.');
                }
            }
            foreach (array_keys($scenarioEvidence) as $evidenceId) {
                $belongsToScenarioFact = false;
                foreach ($scenario->factIds as $factId) {
                    if (($factMap[$factId]['evidence_id'] ?? null) === $evidenceId) {
                        $belongsToScenarioFact = true;
                        break;
                    }
                }
                if (!$belongsToScenarioFact) {
                    throw new LogicException('QA evidence cannot be unrelated to the scenario fact references.');
                }
            }
            $unresolvedIds = [];
            foreach ($scenario->unresolvedReferences as $reference) {
                if (isset($unresolvedIds[$reference['locator']])) {
                    throw new LogicException('QA unresolved references must be unique within a scenario.');
                }
                $unresolvedIds[$reference['locator']] = true;
                $record = $unresolved[$reference['locator']] ?? null;
                if (!is_array($record) || $record['path'] !== $reference['path'] || $record['line'] !== $reference['line'] || $record['kind'] !== $reference['kind']) {
                    throw new LogicException('QA unresolved references must resolve to an upstream unresolved record.');
                }
            }
        }
        $scenarioCount = count($this->qa->scenarios);
        if ($scenarioCount > 1000 || $this->qa->candidateCount > 100000 || $this->qa->candidateCount !== $scenarioCount + $this->qa->omittedCount || $this->qa->candidateCount < 0 || $this->qa->omittedCount < 0) {
            throw new LogicException('QA candidate, generated, and omitted scenario counts must be consistent and bounded.');
        }
        if (count($this->qa->limitations) > 100 || !in_array($this->qa->resultKind, ['SCENARIOS_GENERATED', 'SCENARIOS_OMITTED_BY_LIMIT', 'NO_SUPPORTED_FINDINGS', 'NO_SUPPORTED_RULES_FOR_AVAILABLE_FINDINGS', 'ANALYSIS_NOT_PERFORMED'], true)) {
            throw new LogicException('QA coverage fields must use supported bounded values.');
        }
        foreach ($this->qa->limitations as $limitation) {
            if (!$this->stringWithin($limitation, 1, 1000)) {
                throw new LogicException('QA coverage limitations must be valid bounded UTF-8 strings.');
            }
        }
        if ($this->qa->status === 'NOT_ANALYZED') {
            if ($upstreamStatus !== 'NOT_ANALYZED' || $scenarioCount !== 0 || $this->qa->candidateCount !== 0 || $this->qa->omittedCount !== 0 || $this->qa->resultKind !== 'ANALYSIS_NOT_PERFORMED') {
                throw new LogicException('NOT_ANALYZED QA output must correspond to unavailable upstream analysis and contain no scenarios.');
            }
        } elseif ($upstreamStatus === 'NOT_ANALYZED' || ($upstreamStatus === 'PARTIAL' && $this->qa->status !== 'PARTIAL')) {
            throw new LogicException('QA status cannot claim complete coverage beyond upstream analysis.');
        }
        if ($this->qa->status === 'PARTIAL' && $this->qa->omittedCount === 0 && $upstreamStatus !== 'PARTIAL') {
            throw new LogicException('QA PARTIAL status requires partial upstream coverage or omitted candidates.');
        }
        if ($this->qa->status === 'COMPLETE' && $this->qa->omittedCount > 0) {
            throw new LogicException('QA COMPLETE status requires complete upstream coverage and no omitted candidates.');
        }
        if (($scenarioCount > 0 && $this->qa->resultKind !== 'SCENARIOS_GENERATED')
            || ($scenarioCount === 0 && $this->qa->candidateCount > 0 && $this->qa->resultKind !== 'SCENARIOS_OMITTED_BY_LIMIT')
            || ($this->qa->candidateCount === 0 && $this->qa->resultKind === 'SCENARIOS_GENERATED')
            || ($this->qa->status === 'NOT_ANALYZED') !== ($this->qa->resultKind === 'ANALYSIS_NOT_PERFORMED')) {
            throw new LogicException('QA result kind must agree with the generated scenario count and status.');
        }
    }

    private function validateScenarioShape(QaScenario $scenario): void
    {
        if (preg_match('/^qa-[a-f0-9]{32}$/', $scenario->id) !== 1
            || !in_array($scenario->category, ['HTTP_ROUTE', 'EVENT_SUBSCRIBER', 'CONSOLE_COMMAND', 'SCHEDULED_TASK', 'CONFIGURATION', 'DATABASE_MIGRATION', 'DAL_INTEGRATION', 'PLUGIN_LIFECYCLE', 'SERVICE_DECLARATION', 'UNRESOLVED_DECLARATION'], true)
            || !$this->stringWithin($scenario->title, 1, 300)
            || !$this->stringWithin($scenario->reason, 1, 2000)
            || !$this->stringWithin($scenario->verificationQuestion, 1, 1000)
            || count($scenario->prerequisites) > 20
            || count($scenario->steps) > 20
            || count($scenario->limitations) > 20
            || count($scenario->factIds) > 100
            || count($scenario->evidence) > 100
            || count($scenario->unresolvedReferences) > 20) {
            throw new LogicException('QA scenario fields must satisfy draft v7 bounds.');
        }
        foreach ([...$scenario->prerequisites, ...$scenario->steps, ...$scenario->limitations] as $text) {
            if (!$this->stringWithin($text, 0, 1000)) {
                throw new LogicException('QA scenario list text must satisfy draft v7 bounds.');
            }
        }
        foreach ($scenario->evidence as $reference) {
            if (!$this->stringWithin($reference['evidence_id'], 1, 1024) || !$this->stringWithin($reference['path'], 1, 1024) || $reference['start_line'] < 1 || $reference['end_line'] < $reference['start_line']) {
                throw new LogicException('QA evidence references must satisfy draft v7 bounds.');
            }
        }
        foreach ($scenario->factIds as $factId) {
            if (!$this->stringWithin($factId, 1, 1024)) {
                throw new LogicException('QA fact identifiers must be valid bounded UTF-8 strings.');
            }
        }
        foreach ($scenario->unresolvedReferences as $reference) {
            if (preg_match('/^unresolved-[a-f0-9]{24}$/', $reference['locator']) !== 1 || !$this->stringWithin($reference['kind'], 1, 256) || !$this->stringWithin($reference['path'], 1, 1024) || $reference['line'] < 1) {
                throw new LogicException('QA unresolved references must satisfy draft v7 bounds.');
            }
        }
    }

    private function stringWithin(string $value, int $minimum, int $maximum): bool
    {
        if (preg_match('//u', $value) !== 1) {
            return false;
        }
        return preg_match('/\A.{'.$minimum.','.$maximum.'}\z/us', $value) === 1;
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
