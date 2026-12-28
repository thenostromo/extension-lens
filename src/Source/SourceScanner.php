<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

use FilesystemIterator;
use InvalidArgumentException;
use SplFileInfo;
use UnexpectedValueException;

/**
 * Builds a deterministic index of supported files below one canonical local directory.
 *
 * Nested symlinks, hidden entries, excluded directories, and non-regular files are skipped. The
 * canonical root is accepted when the supplied root itself is a symlink. Identity checks reduce
 * path substitution risk but do not provide atomic filesystem isolation against concurrent changes.
 */
final class SourceScanner
{
    private const array EXCLUDED_DIRECTORIES = ['vendor', 'node_modules', '.git', 'cache', 'caches', '__pycache__'];

    /** @var list<IndexedFile> */
    private array $files = [];

    /** @var list<ScanIssue> */
    private array $issues = [];

    private string $root = '';
    private int $visitedEntries = 0;
    private int $totalBytes = 0;
    private bool $stopped = false;

    public function __construct(private readonly ScanLimits $limits = new ScanLimits())
    {
    }

    public function limits(): ScanLimits
    {
        return $this->limits;
    }

    /**
     * Scan a local directory and retain bounded file snapshots for downstream analysis.
     *
     * Stream wrappers are rejected before filesystem access. File hashes and later PHP parsing
     * use the same in-memory bytes, so evidence refers to the indexed snapshot.
     *
     * @throws InvalidArgumentException If the target uses a stream wrapper or is not an existing directory.
     */
    public function scan(string $directory): SourceIndex
    {
        if ($this->hasStreamScheme($directory)) {
            throw new InvalidArgumentException('Only local filesystem paths are supported.');
        }
        if (preg_match('//u', $directory) !== 1) {
            throw new InvalidArgumentException('Source target must be valid UTF-8.');
        }

        $canonicalRoot = realpath($directory);
        if ($canonicalRoot === false || !is_dir($canonicalRoot)) {
            throw new InvalidArgumentException('Source target must be an existing directory.');
        }

        $this->root = rtrim($canonicalRoot, DIRECTORY_SEPARATOR);
        if ($this->root === '') {
            $this->root = DIRECTORY_SEPARATOR;
        }

        $this->files = [];
        $this->issues = [];
        $this->visitedEntries = 0;
        $this->totalBytes = 0;
        $this->stopped = false;

        $pendingDirectories = [[$canonicalRoot, '', 0]];
        $directoryOffset = 0;
        while (isset($pendingDirectories[$directoryOffset]) && !$this->stopped) {
            [$path, $relativePath, $depth] = $pendingDirectories[$directoryOffset];
            ++$directoryOffset;
            $this->visitDirectory($path, $relativePath, $depth, $pendingDirectories);
        }

        usort($this->files, static fn (IndexedFile $left, IndexedFile $right): int => strcmp($left->path, $right->path));
        usort($this->issues, static fn (ScanIssue $left, ScanIssue $right): int => [$left->path, $left->kind->value, $left->message] <=> [$right->path, $right->kind->value, $right->message]);

        return new SourceIndex($canonicalRoot, $this->files, $this->issues, $this->visitedEntries, $this->totalBytes);
    }

    /**
     * Enumerate at most the remaining visited-entry budget plus one overflow lookahead.
     *
     * The lookahead is not counted as visited and is used only to emit a deterministic limit issue.
     * Directory names are sorted only after the bounded collection is complete.
     *
     * @param list<array{string, string, int}> $pendingDirectories FIFO queue of canonical path, relative path, and depth.
     */
    private function visitDirectory(string $directory, string $relativeDirectory, int $depth, array &$pendingDirectories): void
    {
        if ($this->stopped) {
            return;
        }

        $remainingEntries = $this->limits->maxVisitedEntries - $this->visitedEntries;
        $names = [];
        $overflow = false;
        try {
            $iterator = new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO);
            foreach ($iterator as $entry) {
                if (!$entry instanceof SplFileInfo) {
                    continue;
                }
                if (count($names) >= $remainingEntries) {
                    $overflow = true;
                    break;
                }
                $names[] = $entry->getFilename();
            }
        } catch (UnexpectedValueException) {
            $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativeDirectory === '' ? '.' : $relativeDirectory, 'Could not list directory.');

            return;
        }

        if ($overflow) {
            $this->issues[] = new ScanIssue(ScanIssueKind::VisitedEntriesLimit, $relativeDirectory === '' ? '.' : $relativeDirectory, 'The visited filesystem entry limit was reached; this directory was not partially indexed because it contains more entries than the remaining budget.');
            $this->stopped = true;

            return;
        }

        usort($names, static function (string $left, string $right) use ($relativeDirectory): int {
            if ($relativeDirectory === '') {
                if ($left === 'composer.json') {
                    return $right === 'composer.json' ? 0 : -1;
                }
                if ($right === 'composer.json') {
                    return 1;
                }
            }

            return strcmp($left, $right);
        });
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $relativePath = $relativeDirectory === '' ? $name : $relativeDirectory . '/' . $name;
            if ($this->visitedEntries >= $this->limits->maxVisitedEntries) {
                $this->issues[] = new ScanIssue(ScanIssueKind::VisitedEntriesLimit, $relativeDirectory === '' ? '.' : $relativeDirectory, 'The visited filesystem entry limit was reached; remaining entries in this directory were not visited.');
                $this->stopped = true;

                break;
            }
            ++$this->visitedEntries;

            if (preg_match('//u', $relativePath) !== 1) {
                $this->issues[] = new ScanIssue(ScanIssueKind::InvalidPathEncoding, 'invalid-utf8:' . base64_encode($relativePath), 'Filesystem entry path is not valid UTF-8 and was excluded.');

                continue;
            }

            if (str_starts_with($name, '.')) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ExcludedHidden, $relativePath, 'Hidden filesystem entries are excluded.');

                continue;
            }

            $absolutePath = $directory . DIRECTORY_SEPARATOR . $name;
            $stat = @lstat($absolutePath);
            if ($stat === false) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'Could not inspect filesystem entry.');

                continue;
            }

            $mode = $stat['mode'] & 0170000;
            if ($mode === 0120000) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ExcludedSymlink, $relativePath, 'Symbolic links are excluded.');

                continue;
            }

            if ($mode === 0040000) {
                if (in_array($name, self::EXCLUDED_DIRECTORIES, true)) {
                    $this->issues[] = new ScanIssue(ScanIssueKind::ExcludedDirectory, $relativePath, 'This directory is excluded by name.');

                    continue;
                }

                $childDepth = $depth + 1;
                if ($childDepth > $this->limits->maxDirectoryDepth) {
                    $this->issues[] = new ScanIssue(ScanIssueKind::DirectoryDepthLimit, $relativePath, 'The maximum directory depth was reached.');

                    continue;
                }

                $canonicalPath = realpath($absolutePath);
                if ($canonicalPath === false || !$this->isWithinRoot($canonicalPath)) {
                    $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'Directory path escaped the canonical root.');

                    continue;
                }

                $pendingDirectories[] = [$canonicalPath, $relativePath, $childDepth];

                continue;
            }

            if ($mode !== 0100000) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ExcludedSpecialFile, $relativePath, 'Only regular files are considered.');

                continue;
            }

            $fileType = SourceFileType::fromPath($relativePath);
            if ($fileType === null) {
                $this->issues[] = new ScanIssue(ScanIssueKind::UnsupportedFile, $relativePath, 'File type is not indexed.');

                continue;
            }

            if (count($this->files) >= $this->limits->maxIndexedFiles) {
                $this->issues[] = new ScanIssue(ScanIssueKind::IndexedFilesLimit, $relativePath, 'The indexed file limit was reached.');
                $this->stopped = true;

                break;
            }

            if ($stat['size'] > $this->limits->maxFileBytes) {
                $this->issues[] = new ScanIssue(ScanIssueKind::FileSizeLimit, $relativePath, 'File exceeds the per-file byte limit.');

                continue;
            }

            if ($stat['size'] > $this->limits->maxTotalBytes - $this->totalBytes) {
                $this->issues[] = new ScanIssue(ScanIssueKind::TotalBytesLimit, $relativePath, 'Indexing this file would exceed the total byte limit.');
                $this->stopped = true;

                break;
            }

            $remainingBytes = $this->limits->maxTotalBytes - $this->totalBytes;
            $maxBytesAllowed = min($this->limits->maxFileBytes, $remainingBytes);
            $sourceBytes = $this->readSnapshot($absolutePath, $relativePath, $stat, $maxBytesAllowed);
            if ($sourceBytes === null) {
                continue;
            }

            $size = strlen($sourceBytes);
            if ($size > $this->limits->maxFileBytes) {
                $this->issues[] = new ScanIssue(ScanIssueKind::FileSizeLimit, $relativePath, 'File grew beyond the per-file byte limit while being read.');

                continue;
            }

            if ($size > $this->limits->maxTotalBytes - $this->totalBytes) {
                $this->issues[] = new ScanIssue(ScanIssueKind::TotalBytesLimit, $relativePath, 'File contents exceeded the remaining total byte limit.');
                $this->stopped = true;

                break;
            }

            $this->files[] = new IndexedFile(
                $relativePath,
                $fileType,
                $size,
                hash('sha256', $sourceBytes),
                self::countLines($sourceBytes),
                FileProcessingState::Indexed,
                $sourceBytes,
            );
            $this->totalBytes += $size;
        }

    }

    /**
     * Read one regular-file snapshot without exceeding either byte budget.
     *
     * The open handle's identity and current path are checked against the initial lstat data. These
     * checks detect common replacement races but cannot make path lookup and reading atomic.
     *
     * @param array{dev: int, ino: int, mode: int, size: int} $initialStat
     * @return string|null The complete bounded snapshot, or null when it could not be safely read.
     */
    private function readSnapshot(string $absolutePath, string $relativePath, array $initialStat, int $maxBytesAllowed): ?string
    {
        $canonicalPath = realpath($absolutePath);
        if ($canonicalPath === false || !$this->isWithinRoot($canonicalPath)) {
            $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'File path escaped the canonical root.');

            return null;
        }

        $handle = @fopen($absolutePath, 'rb');
        if ($handle === false) {
            $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'Could not open file for reading.');

            return null;
        }

        try {
            $openedStat = fstat($handle);
            $currentStat = @lstat($absolutePath);
            $currentCanonicalPath = realpath($absolutePath);
            if (
                $openedStat === false
                || $currentStat === false
                || ($openedStat['mode'] & 0170000) !== 0100000
                || ($currentStat['mode'] & 0170000) !== 0100000
                || $openedStat['dev'] !== $initialStat['dev']
                || $openedStat['ino'] !== $initialStat['ino']
                || $openedStat['size'] !== $initialStat['size']
                || $currentStat['dev'] !== $openedStat['dev']
                || $currentStat['ino'] !== $openedStat['ino']
                || $currentCanonicalPath === false
                || !$this->isWithinRoot($currentCanonicalPath)
            ) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'File changed or escaped the canonical root before it could be read.');

                return null;
            }

            $sourceBytes = '';
            $readLimit = $maxBytesAllowed + 1;
            while (!feof($handle) && strlen($sourceBytes) < $readLimit) {
                $chunk = @fread($handle, max(1, min(8192, $readLimit - strlen($sourceBytes))));
                if ($chunk === false || ($chunk === '' && !feof($handle))) {
                    $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'Could not read a stable file snapshot.');

                    return null;
                }
                $sourceBytes .= $chunk;
            }

            $finalStat = fstat($handle);
            if ($finalStat === false || $finalStat['size'] !== $openedStat['size']) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'File changed while being read.');

                return null;
            }

            if (strlen($sourceBytes) > $this->limits->maxFileBytes) {
                return $sourceBytes;
            }
            if (strlen($sourceBytes) !== $openedStat['size']) {
                $this->issues[] = new ScanIssue(ScanIssueKind::ReadError, $relativePath, 'File changed while being read.');

                return null;
            }

            return $sourceBytes;
        } finally {
            fclose($handle);
        }
    }

    private function isWithinRoot(string $canonicalPath): bool
    {
        if ($this->root === DIRECTORY_SEPARATOR) {
            return str_starts_with($canonicalPath, DIRECTORY_SEPARATOR);
        }

        return $canonicalPath === $this->root || str_starts_with($canonicalPath, $this->root . DIRECTORY_SEPARATOR);
    }

    private function hasStreamScheme(string $path): bool
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $path) !== 1) {
            return false;
        }

        return !(strlen($path) >= 3 && ctype_alpha($path[0]) && $path[1] === ':' && ($path[2] === '/' || $path[2] === '\\'));
    }

    private static function countLines(string $sourceBytes): int
    {
        if ($sourceBytes === '') {
            return 0;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $sourceBytes);

        return substr_count($normalized, "\n") + (str_ends_with($normalized, "\n") ? 0 : 1);
    }
}
