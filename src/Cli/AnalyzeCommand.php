<?php

declare(strict_types=1);

namespace ExtensionLens\Cli;

use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\SourceReport;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'analyze', description: 'Index a local extension directory and extract direct PHP syntax facts.')]
final class AnalyzeCommand extends Command
{
    public function __construct(
        private readonly JsonReportRenderer $renderer,
        private readonly SourceAnalysisService $analysisService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('target', InputArgument::REQUIRED, 'Path or identifier of the extension to report on.');
    }

    /**
     * Emit one raw JSON report on stdout and send invalid-input diagnostics to stderr.
     *
     * @throws JsonException If report data cannot be encoded as JSON.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $target = (string) $input->getArgument('target');
        if (trim($target) === '') {
            $this->writeDiagnostic($output, 'The target must not be empty.');

            return ExitCode::InvalidInput->value;
        }

        try {
            $result = $this->analysisService->analyze($target);
        } catch (InvalidArgumentException $exception) {
            $this->writeDiagnostic($output, $exception->getMessage());

            return ExitCode::InvalidInput->value;
        }

        $output->writeln(
            $this->renderer->render(new SourceReport($target, $result)),
            OutputInterface::OUTPUT_RAW,
        );

        return $result->status === AnalysisStatus::NotAnalyzed
            ? ExitCode::AnalysisFailed->value
            : ExitCode::Success->value;
    }

    private function writeDiagnostic(OutputInterface $output, string $message): void
    {
        $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
        $errorOutput->writeln($message);
    }
}
