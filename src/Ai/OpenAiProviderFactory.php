<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

use InvalidArgumentException;

final readonly class OpenAiProviderFactory implements AiProviderFactoryInterface
{
    public function __construct(private HttpTransportInterface $transport = new NativeHttpTransport())
    {
    }

    public function create(string $provider, string $apiKey): AiProviderInterface
    {
        if ($provider !== 'openai') {
            throw new InvalidArgumentException('Unsupported AI provider.');
        }
        return new OpenAiProvider($this->transport, $apiKey);
    }
}
