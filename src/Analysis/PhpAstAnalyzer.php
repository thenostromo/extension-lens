<?php

declare(strict_types=1);

namespace ExtensionLens\Analysis;

use ExtensionLens\Evidence\EvidenceFactory;
use ExtensionLens\Source\FileProcessingState;
use ExtensionLens\Source\ScanIssue;
use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\SourceFileType;
use ExtensionLens\Source\SourceIndex;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Throwable;

final class PhpAstAnalyzer
{
    public function analyze(SourceIndex $sourceIndex): AstAnalysisResult
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $files = [];
        $issues = $sourceIndex->issues;
        $facts = [];
        $evidence = [];
        $unresolved = [];

        foreach ($sourceIndex->files as $source) {
            if ($source->type !== SourceFileType::Php) {
                $files[] = $source;

                continue;
            }

            $parseErrors = new Collecting();
            try {
                $statements = $parser->parse($source->sourceBytes(), $parseErrors);
            } catch (Throwable $exception) {
                $statements = null;
                $parseErrors->handleError(new \PhpParser\Error($exception->getMessage(), ['startLine' => 1]));
            }

            if ($statements === null || $parseErrors->hasErrors()) {
                $firstError = $parseErrors->getErrors()[0] ?? null;
                $line = $firstError?->getStartLine() ?? 1;
                $message = $firstError?->getMessage() ?? 'Parser returned no statements.';
                $files[] = $source->withState(FileProcessingState::ParseError);
                $issues[] = new ScanIssue(ScanIssueKind::PhpParseError, $source->path, 'PHP parse error at line ' . $line . ': ' . $message);

                continue;
            }

            $visitor = new PhpFactVisitor($source, new EvidenceFactory());
            try {
                $nameErrors = new Collecting();
                $traverser = new NodeTraverser(new NameResolver($nameErrors, ['replaceNodes' => false]), $visitor);
                $traverser->traverse($statements);
            } catch (Throwable $exception) {
                $files[] = $source->withState(FileProcessingState::ParseError);
                $issues[] = new ScanIssue(ScanIssueKind::PhpParseError, $source->path, 'PHP AST extraction failed: ' . $exception->getMessage());

                continue;
            }

            $files[] = $source->withState(FileProcessingState::Parsed);
            array_push($facts, ...$visitor->facts());
            array_push($evidence, ...$visitor->evidence());
            array_push($unresolved, ...$visitor->unresolved());
        }

        usort($facts, static fn ($left, $right): int => strcmp($left->id, $right->id));
        usort($evidence, static fn ($left, $right): int => [$left->path, $left->startLine, $left->endLine, $left->id] <=> [$right->path, $right->startLine, $right->endLine, $right->id]);
        usort($unresolved, static fn ($left, $right): int => [$left->path, $left->line, $left->kind, $left->reason] <=> [$right->path, $right->line, $right->kind, $right->reason]);

        $updatedIndex = new SourceIndex($sourceIndex->canonicalRoot, $files, $issues, $sourceIndex->visitedEntries, $sourceIndex->totalBytes);

        return new AstAnalysisResult($updatedIndex, $facts, $evidence, $unresolved);
    }
}
