<?php

declare(strict_types=1);

namespace ExtensionLens\Cli;

use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use ValueError;

#[AsCommand(name: 'analyze', description: 'Analyze a local extension and its statically supported platform declarations.')]
final class AnalyzeCommand extends Command
{
    public function __construct(
        private readonly JsonReportRenderer $renderer,
        private readonly SourceAnalysisService $analysisService,
        private readonly ShopwareAnalyzer $shopwareAnalyzer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('target', InputArgument::REQUIRED, 'Path or identifier of the extension to report on.');
        $this->addOption('platform', null, InputOption::VALUE_REQUIRED, 'Platform analysis mode: auto, shopware, or none.', 'auto');
        $this->addOption('semantic', null, InputOption::VALUE_REQUIRED, 'Semantic analysis mode: static or none.', 'none');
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
            $selection = PlatformSelection::from(strtolower((string) $input->getOption('platform')));
        } catch (ValueError) {
            $this->writeDiagnostic($output, 'The platform must be one of: auto, shopware, none.');

            return ExitCode::InvalidInput->value;
        }
        $semanticMode = strtolower((string) $input->getOption('semantic'));
        if (!in_array($semanticMode, ['none', 'static'], true)) {
            $this->writeDiagnostic($output, 'The semantic mode must be one of: none, static.');
            return ExitCode::InvalidInput->value;
        }

        try {
            $result = $this->analysisService->analyze($target);
        } catch (InvalidArgumentException $exception) {
            $this->writeDiagnostic($output, $exception->getMessage());

            return ExitCode::InvalidInput->value;
        }
        $platform = $this->shopwareAnalyzer->analyze($result, $selection);

        $report = new AdvancedPlatformReport($target, $result, $platform);
        if ($semanticMode === 'static') {
            $upstreamReport = $report->toArray();
            $input = (new ShopwareSemanticInputFactory())->create($result, $platform, $upstreamReport['analysis']['status']);
            $report = new SemanticReport($target, $result, $platform, (new SemanticAnalyzer())->analyze($input));
        }
        $output->writeln($this->renderer->render($report), OutputInterface::OUTPUT_RAW);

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
