<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Source\FileProcessingState;
use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\ScanLimits;
use ExtensionLens\Source\SourceFileType;
use ExtensionLens\Source\SourceScanner;

/** Coordinates local scanning, PHP syntax extraction, evidence validation, and status calculation. */
final readonly class SourceAnalysisService
{
    public function __construct(
        private SourceScanner $scanner,
        private PhpAstAnalyzer $phpAstAnalyzer,
        private EvidenceValidator $evidenceValidator,
    ) {
    }

    /**
     * Analyze a local directory within the configured scanner limits.
     *
     * The target is treated as source data only. It is never executed, and scanner or parser
     * limitations are reflected in the returned status and coverage. When a specialized platform
     * stage may run, generic syntax output receives only its policy allocation; the returned result
     * still carries the original global limits so the platform stage can use the reserved capacity.
     *
     * @throws \InvalidArgumentException If the target is not an allowed existing local directory.
     * @throws \LogicException If generated evidence violates an integrity invariant.
     */
    public function analyze(string $target, bool $reservePlatformCapacity = false): SourceAnalysisResult
    {
        $globalLimits = $this->scanner->limits();
        $allocation = AnalysisBudgetAllocation::forLimits($globalLimits, $reservePlatformCapacity);
        $sourceLimits = new ScanLimits(
            $globalLimits->maxVisitedEntries,
            $globalLimits->maxIndexedFiles,
            $globalLimits->maxFileBytes,
            $globalLimits->maxTotalBytes,
            $globalLimits->maxDirectoryDepth,
            $allocation->sourceFacts,
            $allocation->sourceUnresolved,
        );
        $ast = $this->phpAstAnalyzer->analyze($this->scanner->scan($target), $sourceLimits);
        $this->evidenceValidator->validate($ast->sourceIndex, $ast->evidence, $ast->facts, $ast->unresolved);

        $phpFiles = 0;
        $parsedPhpFiles = 0;
        $parseErrorPhpFiles = 0;
        foreach ($ast->sourceIndex->files as $file) {
            if ($file->type !== SourceFileType::Php) {
                continue;
            }
            ++$phpFiles;
            if ($file->state === FileProcessingState::Parsed) {
                ++$parsedPhpFiles;
            } elseif ($file->state === FileProcessingState::ParseError) {
                ++$parseErrorPhpFiles;
            }
        }

        $limitIssues = 0;
        $excludedEntries = 0;
        $partialKinds = [
            ScanIssueKind::ReadError,
            ScanIssueKind::FileSizeLimit,
            ScanIssueKind::TotalBytesLimit,
            ScanIssueKind::IndexedFilesLimit,
            ScanIssueKind::VisitedEntriesLimit,
            ScanIssueKind::DirectoryDepthLimit,
            ScanIssueKind::PhpParseError,
            ScanIssueKind::PhpNameResolutionError,
            ScanIssueKind::InvalidPathEncoding,
            ScanIssueKind::InvalidSourceEncoding,
            ScanIssueKind::FactsLimit,
            ScanIssueKind::UnresolvedLimit,
        ];
        $isPartial = false;
        foreach ($ast->sourceIndex->issues as $issue) {
            if (in_array($issue->kind, [
                ScanIssueKind::ExcludedHidden,
                ScanIssueKind::ExcludedDirectory,
                ScanIssueKind::ExcludedSymlink,
                ScanIssueKind::ExcludedSpecialFile,
                ScanIssueKind::UnsupportedFile,
                ScanIssueKind::InvalidPathEncoding,
            ], true)) {
                ++$excludedEntries;
            }
            if (in_array($issue->kind, [
                ScanIssueKind::FileSizeLimit,
                ScanIssueKind::TotalBytesLimit,
                ScanIssueKind::IndexedFilesLimit,
                ScanIssueKind::VisitedEntriesLimit,
                ScanIssueKind::DirectoryDepthLimit,
                ScanIssueKind::FactsLimit,
                ScanIssueKind::UnresolvedLimit,
            ], true)) {
                ++$limitIssues;
            }
            if (in_array($issue->kind, $partialKinds, true)) {
                $isPartial = true;
            }
        }

        $status = $ast->sourceIndex->files === []
            ? AnalysisStatus::NotAnalyzed
            : ($isPartial ? AnalysisStatus::Partial : AnalysisStatus::Complete);

        return new SourceAnalysisResult($ast, $status, [
            'visited_entries' => $ast->sourceIndex->visitedEntries,
            'indexed_files' => count($ast->sourceIndex->files),
            'indexed_bytes' => $ast->sourceIndex->totalBytes,
            'php_files' => $phpFiles,
            'parsed_php_files' => $parsedPhpFiles,
            'parse_error_php_files' => $parseErrorPhpFiles,
            'excluded_entries' => $excludedEntries,
            'limit_issues' => $limitIssues,
            'facts' => count($ast->facts),
            'unresolved_references' => count($ast->unresolved),
        ], $globalLimits);
    }
}
