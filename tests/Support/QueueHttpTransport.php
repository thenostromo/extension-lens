<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Support;

use ExtensionLens\Ai\HttpResponse;
use ExtensionLens\Ai\HttpTransportInterface;
use Throwable;

final class QueueHttpTransport implements HttpTransportInterface
{
    /** @var list<array{url: string, headers: array<string, string>, body: string, timeout: int, max_bytes: int}> */
    public array $calls = [];

    public function __construct(private readonly HttpResponse|Throwable $response)
    {
    }

    public function post(string $url, array $headers, string $body, int $timeoutSeconds, int $maxResponseBytes): HttpResponse
    {
        $this->calls[] = ['url' => $url, 'headers' => $headers, 'body' => $body, 'timeout' => $timeoutSeconds, 'max_bytes' => $maxResponseBytes];
        if ($this->response instanceof Throwable) {
            throw $this->response;
        }
        return $this->response;
    }
}
