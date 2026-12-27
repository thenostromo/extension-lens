<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

interface AiProviderFactoryInterface
{
    public function create(string $provider, string $apiKey): AiProviderInterface;
}
