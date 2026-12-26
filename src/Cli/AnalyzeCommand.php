<?php

declare(strict_types=1);

namespace ExtensionLens\Cli;

use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Report;
use JsonException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'analyze', description: 'Create a report that states source analysis is not yet available.')]
final class AnalyzeCommand extends Command
{
    public function __construct(private readonly JsonReportRenderer $renderer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('target', InputArgument::REQUIRED, 'Path or identifier of the extension to report on.');
    }

    /** @throws JsonException */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $target = (string) $input->getArgument('target');
        if (trim($target) === '') {
            $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
            $errorOutput->writeln('The target must not be empty.');

            return ExitCode::InvalidInput->value;
        }

        $output->writeln(
            $this->renderer->render(new Report($target)),
            OutputInterface::OUTPUT_RAW,
        );

        return ExitCode::AnalysisFailed->value;
    }
}
