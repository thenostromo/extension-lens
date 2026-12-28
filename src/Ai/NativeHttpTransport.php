<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

/** Small bounded HTTPS transport used only by the explicit provider path. */
final class NativeHttpTransport implements HttpTransportInterface
{
    public function post(string $url, array $headers, string $body, int $timeoutSeconds, int $maxResponseBytes): HttpResponse
    {
        if (!str_starts_with($url, 'https://api.openai.com/') || $timeoutSeconds < 1 || $timeoutSeconds > AiRequest::MAX_TIMEOUT_SECONDS || $maxResponseBytes < 1) {
            throw new AiProviderException('TRANSPORT_CONFIGURATION', false);
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            if (preg_match('/[^A-Za-z0-9-]/', $name) === 1 || str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new AiProviderException('TRANSPORT_CONFIGURATION', false);
            }
            $headerLines[] = $name . ': ' . $value;
        }

        if (function_exists('curl_init')) {
            return $this->postWithCurl($url, $headerLines, $body, $timeoutSeconds, $maxResponseBytes);
        }

        return $this->postWithStreams($url, $headerLines, $body, $timeoutSeconds, $maxResponseBytes);
    }

    /** @param list<string> $headerLines */
    private function postWithCurl(string $url, array $headerLines, string $body, int $timeoutSeconds, int $maxResponseBytes): HttpResponse
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new AiProviderException('TRANSPORT_ERROR', false);
        }

        $responseBody = '';
        $headerBytes = 0;
        $responseLimitHit = false;
        $headerLimit = 65536;
        $configured = curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeoutSeconds * 1000, 10000),
            CURLOPT_TIMEOUT_MS => $timeoutSeconds * 1000,
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$responseBody, &$responseLimitHit, $maxResponseBytes): int {
                if (strlen($responseBody) + strlen($chunk) > $maxResponseBytes) {
                    $responseLimitHit = true;

                    return 0;
                }
                $responseBody .= $chunk;

                return strlen($chunk);
            },
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headerBytes, &$responseLimitHit, $headerLimit): int {
                $headerBytes += strlen($line);
                if ($headerBytes > $headerLimit) {
                    $responseLimitHit = true;

                    return 0;
                }

                return strlen($line);
            },
        ]);
        if (!$configured) {
            curl_close($handle);
            throw new AiProviderException('TRANSPORT_CONFIGURATION', false);
        }

        $success = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $errorCode = curl_errno($handle);
        curl_close($handle);

        if ($responseLimitHit) {
            throw new AiProviderException('RESPONSE_LIMIT');
        }
        if ($success === false) {
            throw new AiProviderException($errorCode === CURLE_OPERATION_TIMEDOUT ? 'TIMEOUT' : 'TRANSPORT_ERROR');
        }
        if ($statusCode < 100) {
            throw new AiProviderException('TRANSPORT_ERROR');
        }

        return new HttpResponse($statusCode, $responseBody);
    }

    /** @param list<string> $headerLines */
    private function postWithStreams(string $url, array $headerLines, string $body, int $timeoutSeconds, int $maxResponseBytes): HttpResponse
    {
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
        try {
            while (!feof($stream)) {
                stream_set_timeout($stream, $timeoutSeconds);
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
