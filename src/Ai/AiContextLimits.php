<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

use InvalidArgumentException;

/** Limits the amount of source and analysis context prepared for one provider request. */
final readonly class AiContextLimits
{
    public function __construct(
        public int $maxExcerptBytes = 4096,
        public int $maxExcerpts = 24,
        public int $maxRequestBytes = 32768,
        public int $maxObservations = 100,
        public int $maxProviderRequestBytes = 32768,
        public int $maxOutputTokens = 2048,
    ) {
        if ($maxExcerptBytes < 1 || $maxExcerpts < 0 || $maxRequestBytes < 256 || $maxObservations < 1 || $maxProviderRequestBytes < 256 || $maxOutputTokens < 16 || $maxOutputTokens > 16384) {
            throw new InvalidArgumentException('AI context limits must be positive and allow a minimal request.');
        }
    }
}
