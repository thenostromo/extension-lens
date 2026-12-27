<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

interface HttpTransportInterface
{
    /** @param array<string, string> $headers */
    public function post(string $url, array $headers, string $body, int $timeoutSeconds, int $maxResponseBytes): HttpResponse;
}
