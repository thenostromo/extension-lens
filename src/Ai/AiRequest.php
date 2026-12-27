<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Provider request carrying only the bounded context selected by the local builder. */
final readonly class AiRequest
{
    public function __construct(public string $model, public AiContext $context, public int $maxRequestBytes = 32768, public int $maxOutputTokens = 2048)
    {
    }
}
