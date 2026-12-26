<?php

declare(strict_types=1);

namespace ExtensionLens\Application;

use ExtensionLens\Cli\ExitCode;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class ExtensionLensApplication extends Application
{
    private ?int $handledErrorExitCode = null;

    public function run(?InputInterface $input = null, ?OutputInterface $output = null): int
    {
        $this->handledErrorExitCode = null;
        $exitCode = parent::run($input, $output);

        return $this->handledErrorExitCode ?? $exitCode;
    }

    public function renderThrowable(Throwable $e, OutputInterface $output): void
    {
        $this->handledErrorExitCode = $e instanceof ExceptionInterface
            ? ExitCode::InvalidInput->value
            : ExitCode::AnalysisFailed->value;

        parent::renderThrowable($e, $output);
    }
}
