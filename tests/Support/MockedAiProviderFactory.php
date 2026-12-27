<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Support;

use ExtensionLens\Ai\AiProviderFactoryInterface;
use ExtensionLens\Ai\AiProviderInterface;
use InvalidArgumentException;

final class MockedAiProviderFactory implements AiProviderFactoryInterface
{
    public int $creationCount = 0;
    public ?MockedAiProvider $provider = null;

    public function __construct(private bool $fail = false)
    {
    }

    public function create(string $provider, string $apiKey): AiProviderInterface
    {
        if ($provider !== 'openai' || $apiKey !== 'fixture-key') {
            throw new InvalidArgumentException('Unexpected mocked provider configuration.');
        }
        $this->creationCount++;
        $this->provider = new MockedAiProvider($this->fail);

        return $this->provider;
    }
}
