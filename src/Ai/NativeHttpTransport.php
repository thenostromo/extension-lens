<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Small bounded HTTPS transport used only by the explicit provider path. */
final class NativeHttpTransport implements HttpTransportInterface
{
    public function post(string $url, array $headers, string $body, int $timeoutSeconds, int $maxResponseBytes): HttpResponse
    {
        if (!str_starts_with($url, 'https://api.openai.com/') || $timeoutSeconds < 1 || $timeoutSeconds > 60 || $maxResponseBytes < 1) {
            throw new AiProviderException('TRANSPORT_CONFIGURATION', false);
        }
        $headerLines = [];
        foreach ($headers as $name => $value) {
            if (preg_match('/[^A-Za-z0-9-]/', $name) === 1 || str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new AiProviderException('TRANSPORT_CONFIGURATION', false);
            }
            $headerLines[] = $name . ': ' . $value;
        }
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headerLines),
                'content' => $body,
                'timeout' => $timeoutSeconds,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'protocol_version' => 1.1,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $stream = @fopen($url, 'rb', false, $context);
        if (!is_resource($stream)) {
            throw new AiProviderException('TRANSPORT_ERROR');
        }
        $responseBody = '';
        $deadline = hrtime(true) + ($timeoutSeconds * 1_000_000_000);
        try {
            while (!feof($stream)) {
                $remaining = $deadline - hrtime(true);
                if ($remaining <= 0) {
                    throw new AiProviderException('TIMEOUT');
                }
                $seconds = intdiv($remaining, 1_000_000_000);
                $microseconds = (int) (($remaining % 1_000_000_000) / 1000);
                stream_set_timeout($stream, $seconds, $microseconds);
                $chunk = fread($stream, max(1, min(8192, $maxResponseBytes + 1 - strlen($responseBody))));
                if (!is_string($chunk) || $chunk === '') {
                    break;
                }
                $responseBody .= $chunk;
                if (strlen($responseBody) > $maxResponseBytes) {
                    throw new AiProviderException('RESPONSE_LIMIT');
                }
            }
            $metadata = stream_get_meta_data($stream);
        } finally {
            fclose($stream);
        }
        if ($metadata['timed_out'] === true) {
            throw new AiProviderException('TIMEOUT');
        }
        $statusCode = 0;
        foreach (($metadata['wrapper_data'] ?? []) as $line) {
            if (is_string($line) && preg_match('~^HTTP/\S+\s+(\d{3})~', $line, $match) === 1) {
                $statusCode = (int) $match[1];
            }
        }
        if ($statusCode === 0) {
            throw new AiProviderException('TRANSPORT_ERROR');
        }
        return new HttpResponse($statusCode, $responseBody);
    }
}
