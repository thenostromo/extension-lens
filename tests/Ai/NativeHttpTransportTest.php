<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiProviderException;
use ExtensionLens\Ai\NativeHttpTransport;
use PHPUnit\Framework\TestCase;

final class NativeHttpTransportTest extends TestCase
{
    public function testTimeoutOutsideSupportedRangeIsRejectedBeforeNetworkAccess(): void
    {
        foreach ([0, 181] as $timeout) {
            try {
                (new NativeHttpTransport())->post('https://api.openai.com/v1/responses', [], '{}', $timeout, 1024);
                self::fail('Expected timeout configuration rejection.');
            } catch (AiProviderException $exception) {
                self::assertSame('TRANSPORT_CONFIGURATION', $exception->failureCode);
                self::assertFalse($exception->requestAttempted);
            }
        }
    }
}
