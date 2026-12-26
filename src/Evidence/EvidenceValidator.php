<?php

declare(strict_types=1);

namespace ExtensionLens\Evidence;

use ExtensionLens\Source\SourceIndex;
use LogicException;

/** Enforces the source-reference invariants required before evidence can enter a report. */
final class EvidenceValidator
{
    /** @param list<Evidence> $evidence
     *  @param list<Fact> $facts
     *  @param list<UnresolvedReference> $unresolved
     */
    /**
     * Validate evidence identity, source digest, line bounds, fact links, and unresolved locations.
     *
     * Every fact must reference exactly one evidence item whose relative path and digest match an
     * indexed file. A violation is an internal integrity error and prevents report serialization.
     *
     * @param list<Evidence> $evidence
     * @param list<Fact> $facts
     * @param list<UnresolvedReference> $unresolved
     * @throws \LogicException If an evidence or unresolved reference invariant is violated.
     */
    public function validate(SourceIndex $index, array $evidence, array $facts, array $unresolved = []): void
    {
        $filesByPath = [];
        foreach ($index->files as $file) {
            $filesByPath[$file->path] = $file;
        }

        $evidenceById = [];
        foreach ($evidence as $item) {
            if (preg_match('/^ev-[a-f0-9]{64}$/', $item->id) !== 1 || $this->isInvalidRelativePath($item->path)) {
                throw new LogicException('Evidence paths and identifiers must match the report contract.');
            }
            $file = $filesByPath[$item->path] ?? null;
            if ($file === null || preg_match('/^[a-f0-9]{64}$/', $item->sha256) !== 1 || $file->sha256 !== $item->sha256) {
                throw new LogicException('Evidence must reference a file in the source index with the same digest.');
            }
            if ($item->startLine < 1 || $item->endLine < $item->startLine || $item->endLine > $file->lineCount) {
                throw new LogicException('Evidence line range is outside the indexed source file.');
            }
            if (isset($evidenceById[$item->id])) {
                throw new LogicException('Evidence identifiers must be unique.');
            }
            $evidenceById[$item->id] = true;
        }

        $factIds = [];
        foreach ($facts as $fact) {
            if (preg_match('/^fact-[a-f0-9]{64}$/', $fact->id) !== 1 || isset($factIds[$fact->id])) {
                throw new LogicException('Fact identifiers must match the report contract and be unique.');
            }
            $factIds[$fact->id] = true;
            if (!isset($evidenceById[$fact->evidenceId])) {
                throw new LogicException('Every fact must reference an evidence item.');
            }
            if ($fact->classification !== 'DIRECT_CODE_FACT') {
                throw new LogicException('Source AST facts must use DIRECT_CODE_FACT classification.');
            }
        }

        foreach ($unresolved as $reference) {
            if ($this->isInvalidRelativePath($reference->path)) {
                throw new LogicException('Unresolved reference paths must be valid relative paths.');
            }
            $file = $filesByPath[$reference->path] ?? null;
            if ($file === null || $reference->line < 1 || $reference->line > $file->lineCount) {
                throw new LogicException('Unresolved references must point to a valid source index line.');
            }
        }
    }

    private function isInvalidRelativePath(string $path): bool
    {
        $normalized = str_replace('\\', '/', $path);

        return $path === ''
            || str_starts_with($normalized, '/')
            || (strlen($path) >= 3 && ctype_alpha($path[0]) && $path[1] === ':' && ($path[2] === '/' || $path[2] === '\\'))
            || preg_match('//u', $path) !== 1
            || in_array('..', explode('/', $normalized), true);
    }
}
