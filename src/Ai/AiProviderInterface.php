<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

interface AiProviderInterface
{
    public function name(): string;

    /** @throws AiProviderException On any provider, transport, or response decoding failure. */
    public function interpret(AiRequest $request): AiResponse;
}
