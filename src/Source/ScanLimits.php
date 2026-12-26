<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

use InvalidArgumentException;

/**
 * Resource ceilings applied while indexing and extracting PHP syntax facts.
 *
 * Entry, file, and byte limits must be positive. Depth and output-count limits may be zero to
 * disable descent or the corresponding report records. These are workload bounds, not a guarantee
 * of atomic isolation from concurrent filesystem mutation.
 */
final readonly class ScanLimits
{
    public function __construct(
        public int $maxVisitedEntries = 10_000,
        public int $maxIndexedFiles = 1_000,
        public int $maxFileBytes = 1_048_576,
        public int $maxTotalBytes = 33_554_432,
        public int $maxDirectoryDepth = 32,
        public int $maxFacts = 10_000,
        public int $maxUnresolved = 10_000,
    ) {
        if ($maxVisitedEntries < 1 || $maxIndexedFiles < 1 || $maxFileBytes < 1 || $maxTotalBytes < 1 || $maxDirectoryDepth < 0 || $maxFacts < 0 || $maxUnresolved < 0) {
            throw new InvalidArgumentException('Entry and byte limits must be positive; depth, fact, and unresolved limits may be zero.');
        }
    }
}
