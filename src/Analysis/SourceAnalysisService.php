<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\SourceFileType;
use ExtensionLens\Source\SourceScanner;

final readonly class SourceAnalysisService
{
    public function __construct(
        private SourceScanner $scanner,
        private PhpAstAnalyzer $phpAstAnalyzer,
        private EvidenceValidator $evidenceValidator,
    ) {
    }

    public function analyze(string $target): SourceAnalysisResult
    {
        $ast = $this->phpAstAnalyzer->analyze($this->scanner->scan($target));
        $this->evidenceValidator->validate($ast->sourceIndex, $ast->evidence, $ast->facts);

        $phpFiles = 0;
        $parsedPhpFiles = 0;
        $parseErrorPhpFiles = 0;
        foreach ($ast->sourceIndex->files as $file) {
            if ($file->type !== SourceFileType::Php) {
                continue;
            }
            ++$phpFiles;
            if ($file->state->value === 'PARSED') {
                ++$parsedPhpFiles;
            } elseif ($file->state->value === 'PARSE_ERROR') {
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
        ];
        $isPartial = false;
        foreach ($ast->sourceIndex->issues as $issue) {
            if (in_array($issue->kind, [
                ScanIssueKind::ExcludedHidden,
                ScanIssueKind::ExcludedDirectory,
                ScanIssueKind::ExcludedSymlink,
                ScanIssueKind::ExcludedSpecialFile,
                ScanIssueKind::UnsupportedFile,
            ], true)) {
                ++$excludedEntries;
            }
            if (in_array($issue->kind, [
                ScanIssueKind::FileSizeLimit,
                ScanIssueKind::TotalBytesLimit,
                ScanIssueKind::IndexedFilesLimit,
                ScanIssueKind::VisitedEntriesLimit,
                ScanIssueKind::DirectoryDepthLimit,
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
        ]);
    }
}
