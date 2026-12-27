<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Ai\AiAnalysisResult;
use ExtensionLens\Ai\AiResponseValidator;
use LogicException;

/** Contract 6 report preserves the complete validated v5 report and adds separate AI interpretation. */
final readonly class AiReport
{
    public function __construct(private SemanticReport $semanticReport, private AiAnalysisResult $ai)
    {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $report = $this->semanticReport->toArray();
        if (!in_array($this->ai->status, ['COMPLETE', 'PARTIAL', 'FAILED', 'NOT_ANALYZED', 'PREVIEW'], true)) {
            throw new LogicException('AI report status is invalid.');
        }
        if ($this->ai->response !== null) {
            if ($this->ai->context === null) {
                throw new LogicException('AI observations require a recorded request context.');
            }
            (new AiResponseValidator())->validate($this->ai->response, $this->ai->context);
            $directFactIds = array_fill_keys(array_column($report['facts'], 'id'), true);
            $directEvidenceIds = array_fill_keys(array_column($report['evidence'], 'id'), true);
            foreach ($this->ai->context->selectedFiles as $excerpt) {
                if (isset($directEvidenceIds[$excerpt['original_evidence_id']])) {
                    $directEvidenceIds[$excerpt['excerpt_id']] = true;
                }
            }
            foreach ([...$this->ai->response->observations, ...$this->ai->response->unknowns] as $record) {
                foreach ([...$record->factIds, ...$record->evidenceIds] as $id) {
                    if (!isset($directFactIds[$id]) && !isset($directEvidenceIds[$id])) {
                        throw new LogicException('AI interpretation references an item absent from the serialized report.');
                    }
                }
            }
        }
        $hasClaims = $this->ai->response !== null && ($this->ai->response->observations !== [] || $this->ai->response->unknowns !== []);
        if (in_array($this->ai->status, ['FAILED', 'NOT_ANALYZED', 'PREVIEW'], true) && $hasClaims) {
            throw new LogicException('Failed, preview, and unavailable AI results cannot contain interpretation claims.');
        }
        if ($this->ai->status === 'PREVIEW' && ($this->ai->transmissionAuthorized || $this->ai->providerRequestAttempted)) {
            throw new LogicException('AI context preview cannot authorize or attempt transmission.');
        }
        if (in_array($this->ai->status, ['COMPLETE', 'PARTIAL'], true) && (!$this->ai->transmissionAuthorized || !$this->ai->providerRequestAttempted)) {
            throw new LogicException('Successful AI provider analysis requires recorded explicit authorization and request attempt.');
        }
        if ($this->ai->status === 'FAILED' && !$this->ai->transmissionAuthorized) {
            throw new LogicException('AI provider failure requires recorded explicit authorization.');
        }
        $report['schema_version'] = '6.0.0';
        $report['analysis']['stage'] = 'AI_SEMANTIC_ANALYSIS';
        $report['analysis']['upstream_status'] = $report['analysis']['status'];
        if (in_array($this->ai->status, ['FAILED', 'PARTIAL'], true) && $report['analysis']['status'] !== AnalysisStatus::NotAnalyzed->value) {
            $report['analysis']['status'] = AnalysisStatus::Partial->value;
            $report['analysis']['message'] = $this->ai->status === 'FAILED' ? 'AI interpretation failed; validated upstream findings are preserved.' : 'AI context or upstream analysis was partial; validated upstream findings are preserved.';
        } elseif ($this->ai->status === 'NOT_ANALYZED' && $report['analysis']['status'] !== AnalysisStatus::NotAnalyzed->value) {
            $report['analysis']['status'] = AnalysisStatus::Partial->value;
            $report['analysis']['message'] = 'No useful AI interpretation context was available; validated upstream findings are preserved.';
        }
        $report['ai'] = $this->ai->toArray();
        return $report;
    }
}
