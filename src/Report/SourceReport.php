<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Analysis\SourceAnalysisResult;

final readonly class SourceReport
{
    public function __construct(
        private string $target,
        private SourceAnalysisResult $result,
    ) {
        (new ReportIntegrityValidator())->validate($result);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'schema_version' => '2.0.0',
            'product' => 'ExtensionLens',
            'target' => $this->target,
            'analysis' => [
                'stage' => 'SOURCE_INDEX',
                'status' => $this->result->status->value,
                'message' => $this->result->status === AnalysisStatus::Complete
                    ? 'Source indexing and supported PHP AST extraction completed within the declared scan policy.'
                    : ($this->result->status === AnalysisStatus::Partial
                        ? 'Useful source results were produced with scan or parse limitations.'
                        : 'No supported source files were indexed.'),
            ],
            'coverage' => $this->result->coverage,
            'source_index' => $this->result->ast->sourceIndex->toArray(),
            'evidence' => array_map(static fn ($item): array => $item->toArray(), $this->result->ast->evidence),
            'facts' => array_map(static fn ($item): array => $item->toArray(), $this->result->ast->facts),
            'unresolved' => array_map(static fn ($item): array => $item->toArray(), $this->result->ast->unresolved),
        ];
    }
}
