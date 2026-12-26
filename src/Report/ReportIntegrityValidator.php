<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Source\FileProcessingState;
use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\SourceFileType;
use LogicException;

/** Checks consistency between analysis status, coverage, indexed files, and report references. */
final readonly class ReportIntegrityValidator
{
    public function __construct(private EvidenceValidator $evidenceValidator = new EvidenceValidator())
    {
    }

    /**
     * Reject a result that cannot be represented truthfully by the current report contract.
     *
     * COMPLETE requires a parse outcome for every indexed PHP file and no partial-analysis issue;
     * it does not assert that business behavior has been inferred.
     *
     * @throws LogicException If status, coverage, evidence, or source-index invariants disagree.
     */
    public function validate(SourceAnalysisResult $result): void
    {
        $index = $result->ast->sourceIndex;
        $files = $index->files;
        $phpFiles = array_values(array_filter($files, static fn ($file): bool => $file->type === SourceFileType::Php));
        $parsed = count(array_filter($phpFiles, static fn ($file): bool => $file->state === FileProcessingState::Parsed));
        $parseErrors = count(array_filter($phpFiles, static fn ($file): bool => $file->state === FileProcessingState::ParseError));
        if ($parsed + $parseErrors !== count($phpFiles)) {
            throw new LogicException('Every indexed PHP file must have a parse outcome.');
        }

        $expectedCoverage = [
            'visited_entries' => $index->visitedEntries,
            'indexed_files' => count($files),
            'indexed_bytes' => array_sum(array_map(static fn ($file): int => $file->size, $files)),
            'php_files' => count($phpFiles),
            'parsed_php_files' => $parsed,
            'parse_error_php_files' => $parseErrors,
            'excluded_entries' => $this->countIssues($index->issues, [
                ScanIssueKind::ExcludedHidden,
                ScanIssueKind::ExcludedDirectory,
                ScanIssueKind::ExcludedSymlink,
                ScanIssueKind::ExcludedSpecialFile,
                ScanIssueKind::UnsupportedFile,
                ScanIssueKind::InvalidPathEncoding,
            ]),
            'limit_issues' => $this->countIssues($index->issues, [
                ScanIssueKind::FileSizeLimit,
                ScanIssueKind::TotalBytesLimit,
                ScanIssueKind::IndexedFilesLimit,
                ScanIssueKind::VisitedEntriesLimit,
                ScanIssueKind::DirectoryDepthLimit,
                ScanIssueKind::FactsLimit,
                ScanIssueKind::UnresolvedLimit,
            ]),
            'facts' => count($result->ast->facts),
            'unresolved_references' => count($result->ast->unresolved),
        ];
        if ($result->coverage !== $expectedCoverage) {
            throw new LogicException('Report coverage does not match the source index and extracted results.');
        }
        if (count($result->ast->evidence) !== count($result->ast->facts)) {
            throw new LogicException('Each emitted fact must have exactly one evidence item.');
        }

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
        $hasPartialIssue = count(array_filter($index->issues, static fn ($issue): bool => in_array($issue->kind, $partialKinds, true))) > 0;
        $expectedStatus = $files === []
            ? AnalysisStatus::NotAnalyzed
            : ($hasPartialIssue ? AnalysisStatus::Partial : AnalysisStatus::Complete);
        if ($result->status !== $expectedStatus) {
            throw new LogicException('Report analysis status does not match source coverage and issues.');
        }
        if ($result->status === AnalysisStatus::NotAnalyzed && ($result->ast->facts !== [] || $result->ast->evidence !== [] || $result->ast->unresolved !== [])) {
            throw new LogicException('NOT_ANALYZED reports cannot contain facts, evidence, or unresolved references.');
        }

        $this->evidenceValidator->validate($index, $result->ast->evidence, $result->ast->facts, $result->ast->unresolved);
    }

    /** @param list<\ExtensionLens\Source\ScanIssue> $issues
     *  @param list<ScanIssueKind> $kinds
     */
    private function countIssues(array $issues, array $kinds): int
    {
        return count(array_filter($issues, static fn ($issue): bool => in_array($issue->kind, $kinds, true)));
    }
}
