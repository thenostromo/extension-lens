<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Report\AnalysisStatus;

final readonly class SourceAnalysisResult
{
    /** @param array{visited_entries: int, indexed_files: int, indexed_bytes: int, php_files: int, parsed_php_files: int, parse_error_php_files: int, excluded_entries: int, limit_issues: int, facts: int, unresolved_references: int} $coverage */
    public function __construct(
        public AstAnalysisResult $ast,
        public AnalysisStatus $status,
        public array $coverage,
    ) {
    }
}
