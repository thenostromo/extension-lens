<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Provider request carrying only the bounded context selected by the local builder. */
final readonly class AiRequest
{
    public const DEFAULT_TIMEOUT_SECONDS = 30;
    public const MAX_TIMEOUT_SECONDS = 180;

    public function __construct(
        public string $model,
        public AiContext $context,
        public int $maxRequestBytes = 32768,
        public int $maxOutputTokens = 2048,
        public int $timeoutSeconds = self::DEFAULT_TIMEOUT_SECONDS,
        public ?AiExecutionDiagnostics $diagnostics = null,
    ) {
    }
}
