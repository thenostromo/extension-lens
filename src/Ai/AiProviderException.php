<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

use RuntimeException;

/** Safe provider failure. Its public message never includes upstream diagnostics or credentials. */
final class AiProviderException extends RuntimeException
{
    public function __construct(public readonly string $failureCode = 'PROVIDER_ERROR', public readonly bool $requestAttempted = true)
    {
        parent::__construct('AI provider request failed.');
    }
}
