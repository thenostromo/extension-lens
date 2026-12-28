<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiAnalysisResult;
use ExtensionLens\Ai\AiContext;
use ExtensionLens\Ai\AiContextLimits;
use ExtensionLens\Ai\AiContextMode;
use ExtensionLens\Ai\AiDiagnosticsFormatter;
use ExtensionLens\Ai\AiExecutionDiagnostics;
use PHPUnit\Framework\TestCase;

final class AiDiagnosticsFormatterTest extends TestCase
{
    public function testDiagnosticsExposeOnlySafeExecutionMetadata(): void
    {
        $diagnostics = new AiExecutionDiagnostics();
        $diagnostics->recordHttpResponse(200, 'incomplete', 'max_output_tokens', ['input_tokens' => 50800, 'output_tokens' => 2048, 'total_tokens' => 52848]);
        $diagnostics->recordElapsedMilliseconds(36123);
        $context = new AiContext(AiContextMode::SelectedSource, '{"source_excerpt":"synthetic-private-excerpt"}', [
            ['excerpt_id' => 'excerpt-a', 'original_evidence_id' => 'evidence-a', 'path' => 'src/Example.php', 'original_start_line' => 1, 'original_end_line' => 2, 'selected_start_line' => 1, 'selected_end_line' => 2, 'redacted' => false, 'truncated' => false, 'bytes' => 42],
        ], ['fact-a'], ['evidence-a'], []);
        $result = new AiAnalysisResult('FAILED', 'openai', 'fixture-model', $context, null, 'INCOMPLETE_RESPONSE', [], true, true, false, $diagnostics);
        $formatted = (new AiDiagnosticsFormatter())->format($result, new AiContextLimits(maxProviderRequestBytes: 65536, maxOutputTokens: 2048), 120);

        self::assertStringContainsString('model=fixture-model', $formatted);
        self::assertStringContainsString('provider_status=incomplete', $formatted);
        self::assertStringContainsString('incomplete_reason=max_output_tokens', $formatted);
        self::assertStringContainsString('input_tokens=50800', $formatted);
        self::assertStringContainsString('output_tokens=2048', $formatted);
        self::assertStringContainsString('elapsed_ms=36123', $formatted);
        self::assertStringContainsString('request_attempted=yes', $formatted);
        self::assertStringNotContainsString('synthetic-private-excerpt', $formatted);
        self::assertStringNotContainsString('source_excerpt', $formatted);
    }
}
