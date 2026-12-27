<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Support;

use ExtensionLens\Ai\AiProviderFactoryInterface;
use ExtensionLens\Ai\AiProviderInterface;
use InvalidArgumentException;

final readonly class MockedAiProviderFactory implements AiProviderFactoryInterface
{
    public function __construct(private bool $fail = false)
    {
    }

    public function create(string $provider, string $apiKey): AiProviderInterface
    {
        if ($provider !== 'openai' || $apiKey !== 'fixture-key') {
            throw new InvalidArgumentException('Unexpected mocked provider configuration.');
        }
        return new MockedAiProvider($this->fail);
    }
}
