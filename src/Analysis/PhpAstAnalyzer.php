<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\EvidenceFactory;
use ExtensionLens\Source\FileProcessingState;
use ExtensionLens\Source\ScanIssue;
use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\ScanLimits;
use ExtensionLens\Source\SourceFileType;
use ExtensionLens\Source\SourceIndex;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Throwable;

/**
 * Extracts bounded, syntax-level PHP facts from the exact byte snapshots held by the source index.
 *
 * Name resolution failures and parser errors are recorded as file issues; they do not stop later
 * files from being analyzed and never produce facts for the affected file.
 */
final class PhpAstAnalyzer
{
    public function __construct(private readonly ScanLimits $limits = new ScanLimits())
    {
    }

    /**
     * Analyze indexed PHP files without loading or executing extension code.
     *
     * @return AstAnalysisResult Facts, evidence, and unresolved references in deterministic order.
     */
    public function analyze(SourceIndex $sourceIndex, ?ScanLimits $limits = null): AstAnalysisResult
    {
        $limits ??= $this->limits;
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $files = [];
        $issues = $sourceIndex->issues;
        $facts = [];
        $evidence = [];
        $unresolved = [];
        $factsLimitReported = false;
        $unresolvedLimitReported = false;

        foreach ($sourceIndex->files as $source) {
            if ($source->type !== SourceFileType::Php) {
                $files[] = $source;

                continue;
            }

            $parseErrors = new Collecting();
            try {
                $statements = $parser->parse($source->sourceBytes(), $parseErrors);
            } catch (Throwable) {
                $statements = null;
                $parseErrors->handleError(new \PhpParser\Error('PHP parser failed.', ['startLine' => 1]));
            }

            if ($statements === null || $parseErrors->hasErrors()) {
                $firstError = $parseErrors->getErrors()[0] ?? null;
                $line = $firstError?->getStartLine() ?? 1;
                $files[] = $source->withState(FileProcessingState::ParseError);
                $issues[] = new ScanIssue(ScanIssueKind::PhpParseError, $source->path, 'PHP parse error at line ' . $line . '.');

                continue;
            }

            if (preg_match('//u', $source->sourceBytes()) !== 1) {
                $files[] = $source->withState(FileProcessingState::ParseError);
                $issues[] = new ScanIssue(ScanIssueKind::InvalidSourceEncoding, $source->path, 'PHP source is not valid UTF-8 and was not analyzed.');

                continue;
            }

            $visitor = new PhpFactVisitor($source, new EvidenceFactory(), $limits->maxFacts - count($facts), $limits->maxUnresolved - count($unresolved));
            $nameErrors = new Collecting();
            try {
                $traverser = new NodeTraverser(new NameResolver($nameErrors, ['replaceNodes' => false]), $visitor);
                $traverser->traverse($statements);
            } catch (Throwable) {
                $files[] = $source->withState(FileProcessingState::ParseError);
                $issues[] = new ScanIssue(ScanIssueKind::PhpNameResolutionError, $source->path, 'PHP AST name resolution failed.');

                continue;
            }

            if ($nameErrors->hasErrors()) {
                $files[] = $source->withState(FileProcessingState::ParseError);
                $issues[] = new ScanIssue(ScanIssueKind::PhpNameResolutionError, $source->path, 'PHP name resolution reported ambiguous or duplicate declarations; facts for this file were discarded.');

                continue;
            }

            $files[] = $source->withState(FileProcessingState::Parsed);
            array_push($facts, ...$visitor->facts());
            array_push($evidence, ...$visitor->evidence());
            array_push($unresolved, ...$visitor->unresolved());
            if ($visitor->factsLimited() && !$factsLimitReported) {
                $issues[] = new ScanIssue(ScanIssueKind::FactsLimit, '.', 'The report fact limit was reached; additional PHP facts were omitted.');
                $factsLimitReported = true;
            }
            if ($visitor->unresolvedLimited() && !$unresolvedLimitReported) {
                $issues[] = new ScanIssue(ScanIssueKind::UnresolvedLimit, '.', 'The unresolved reference limit was reached; additional references were omitted.');
                $unresolvedLimitReported = true;
            }
        }

        usort($facts, static fn ($left, $right): int => strcmp($left->id, $right->id));
        usort($evidence, static fn ($left, $right): int => [$left->path, $left->startLine, $left->endLine, $left->id] <=> [$right->path, $right->startLine, $right->endLine, $right->id]);
        usort($unresolved, static fn ($left, $right): int => [$left->path, $left->line, $left->kind, $left->reason] <=> [$right->path, $right->line, $right->kind, $right->reason]);

        $updatedIndex = new SourceIndex($sourceIndex->canonicalRoot, $files, $issues, $sourceIndex->visitedEntries, $sourceIndex->totalBytes);

        return new AstAnalysisResult($updatedIndex, $facts, $evidence, $unresolved);
    }
}
