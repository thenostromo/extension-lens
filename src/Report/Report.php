<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

final readonly class Report
{
    public function __construct(public string $target)
    {
    }

    /** @return array{schema_version: string, product: string, target: string, analysis: array{status: string, message: string}, evidence: list<never>} */
    public function toArray(): array
    {
        return [
            'schema_version' => '1.0.0',
            'product' => 'ExtensionLens',
            'target' => $this->target,
            'analysis' => [
                'status' => AnalysisStatus::NotAnalyzed->value,
                'message' => 'Source analysis is not implemented in this version.',
            ],
            'evidence' => [],
        ];
    }
}
