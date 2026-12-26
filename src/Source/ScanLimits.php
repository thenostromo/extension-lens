<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

use InvalidArgumentException;

final readonly class ScanLimits
{
    public function __construct(
        public int $maxVisitedEntries = 10_000,
        public int $maxIndexedFiles = 1_000,
        public int $maxFileBytes = 1_048_576,
        public int $maxTotalBytes = 33_554_432,
        public int $maxDirectoryDepth = 32,
    ) {
        if ($maxVisitedEntries < 1 || $maxIndexedFiles < 1 || $maxFileBytes < 1 || $maxTotalBytes < 1 || $maxDirectoryDepth < 0) {
            throw new InvalidArgumentException('Scan limits must be positive, except directory depth which may be zero.');
        }
    }
}
