<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use PHPUnit\Framework\TestCase;

final class ExecutableCliTest extends TestCase
{
    public function testReleaseCandidateVersionIsReportedByTheExecutable(): void
    {
        $result = $this->runCli(['--version']);

        self::assertSame(0, $result['exitCode']);
        self::assertStringContainsString('ExtensionLens 0.2.0', $result['stdout']);
        self::assertSame('', $result['stderr']);
    }

    public function testMissingTargetReturnsTwoAndWritesDiagnosticToStderr(): void
    {
        $result = $this->runCli(['analyze']);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertNotSame('', $result['stderr']);
        self::assertStringNotContainsString('{', $result['stderr']);
    }

    public function testUnknownOptionReturnsTwoAndWritesDiagnosticToStderr(): void
    {
        $result = $this->runCli(['analyze', 'fixture-target', '--unknown-option']);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertNotSame('', $result['stderr']);
        self::assertStringNotContainsString('{', $result['stderr']);
    }

    public function testInvalidFormatReturnsTwoAndWritesDiagnosticToStderr(): void
    {
        $result = $this->runCli(['analyze', 'fixtures/shopware/SyntheticIntegration', '--format=html']);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('format must be one of', $result['stderr']);
    }

    public function testAiMarkdownCombinationIsRejectedBeforeAnyProviderSetup(): void
    {
        $result = $this->runCli(['analyze', 'fixtures/shopware/SyntheticIntegration', '--format=markdown', '--semantic=ai', '--ai-provider=openai', '--ai-model=fixture-model', '--ai-preview', '--ai-preview-context']);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('--ai-preview-context is available only with JSON output', $result['stderr']);
    }

    public function testBlankTargetReturnsTwoAndWritesDiagnosticToStderr(): void
    {
        $result = $this->runCli(['analyze', '  ']);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('target must not be empty', $result['stderr']);
    }

    public function testMissingDirectoryReturnsTwoAndWritesDiagnosticToStderr(): void
    {
        $result = $this->runCli(['analyze', sys_get_temp_dir() . '/extension-lens-missing-' . bin2hex(random_bytes(6))]);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('existing directory', $result['stderr']);
    }

    public function testInvalidUtf8TargetReturnsTwoWithoutJsonOutput(): void
    {
        $result = $this->runCli(['analyze', "invalid-\xFF-target"]);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('valid UTF-8', $result['stderr']);
    }

    public function testNotAnalyzedReportIsJsonOnStdoutAndReturnsThree(): void
    {
        $parent = sys_get_temp_dir() . '/extension-lens-<error>café<';
        $target = $parent . '/error>-ansi-\u{001B}-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($parent));
        self::assertTrue(mkdir($target));
        try {
            $result = $this->runCli(['analyze', $target, '--ansi']);
            $report = json_decode($result['stdout'], true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(3, $result['exitCode']);
            self::assertSame('', $result['stderr']);
            self::assertSame($target, $report['target']);
            self::assertSame([], $report['evidence']);
        } finally {
            rmdir($target);
            rmdir($parent);
        }
    }

    /** @param list<string> $arguments
     *  @return array{exitCode: int, stdout: string, stderr: string}
     */
    private function runCli(array $arguments): array
    {
        $command = array_merge([PHP_BINARY, dirname(__DIR__, 2) . '/bin/extension-lens'], $arguments);
        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 2),
        );

        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        return [
            'exitCode' => proc_close($process),
            'stdout' => $stdout,
            'stderr' => $stderr,
        ];
    }
}
