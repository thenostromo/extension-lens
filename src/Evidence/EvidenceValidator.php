<?php

declare(strict_types=1);

namespace ExtensionLens\Evidence;

use ExtensionLens\Source\SourceIndex;
use LogicException;

final class EvidenceValidator
{
    /** @param list<Evidence> $evidence
     *  @param list<Fact> $facts
     */
    public function validate(SourceIndex $index, array $evidence, array $facts): void
    {
        $filesByPath = [];
        foreach ($index->files as $file) {
            $filesByPath[$file->path] = $file;
        }

        $evidenceById = [];
        foreach ($evidence as $item) {
            if ($item->path === '' || str_starts_with($item->path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $item->path) === 1) {
                throw new LogicException('Evidence paths must be relative.');
            }
            if (in_array('..', explode('/', str_replace('\\', '/', $item->path)), true)) {
                throw new LogicException('Evidence paths cannot traverse parent directories.');
            }
            $file = $filesByPath[$item->path] ?? null;
            if ($file === null || $file->sha256 !== $item->sha256) {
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

        foreach ($facts as $fact) {
            if (!isset($evidenceById[$fact->evidenceId])) {
                throw new LogicException('Every fact must reference an evidence item.');
            }
            if ($fact->classification !== 'DIRECT_CODE_FACT') {
                throw new LogicException('Source AST facts must use DIRECT_CODE_FACT classification.');
            }
        }
    }
}
