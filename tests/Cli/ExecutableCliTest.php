<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use PHPUnit\Framework\TestCase;

final class ExecutableCliTest extends TestCase
{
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

    public function testBlankTargetReturnsTwoAndWritesDiagnosticToStderr(): void
    {
        $result = $this->runCli(['analyze', '  ']);

        self::assertSame(2, $result['exitCode']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('target must not be empty', $result['stderr']);
    }

    public function testNotAnalyzedReportIsJsonOnStdoutAndReturnsThree(): void
    {
        $target = 'fixture/<error>target</error>';
        $result = $this->runCli(['analyze', $target, '--ansi']);
        $report = json_decode($result['stdout'], true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(3, $result['exitCode']);
        self::assertSame('', $result['stderr']);
        self::assertSame($target, $report['target']);
        self::assertSame([], $report['evidence']);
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
