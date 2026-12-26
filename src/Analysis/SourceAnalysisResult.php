<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Source\ScanLimits;

/**
 * Final outcome of a local source analysis pass.
 *
 * Coverage counts describe indexed source and extracted syntax only; COMPLETE does not claim that
 * the extension's business behavior has been fully understood.
 *
 * @phpstan-type Coverage array{visited_entries: int, indexed_files: int, indexed_bytes: int, php_files: int, parsed_php_files: int, parse_error_php_files: int, excluded_entries: int, limit_issues: int, facts: int, unresolved_references: int}
 */
final readonly class SourceAnalysisResult
{
    /** @param Coverage $coverage Counts must agree with the source index and emitted records. */
    public function __construct(
        public AstAnalysisResult $ast,
        public AnalysisStatus $status,
        public array $coverage,
        public ScanLimits $limits = new ScanLimits(),
    ) {
    }
}
