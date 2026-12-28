<?php

declare(strict_types=1);

namespace ExtensionLens\Cli;

use ExtensionLens\Ai\AiAnalysisService;
use ExtensionLens\Ai\AiContextBuilder;
use ExtensionLens\Ai\AiContextLimits;
use ExtensionLens\Ai\AiContextMode;
use ExtensionLens\Ai\AiDiagnosticsFormatter;
use ExtensionLens\Ai\AiProviderFactoryInterface;
use ExtensionLens\Ai\AiRequest;
use ExtensionLens\Ai\OpenAiProviderFactory;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Qa\QaScenarioGenerator;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\AiReport;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Presentation\MarkdownReportRenderer;
use ExtensionLens\Report\Presentation\ReportPresentationInterface;
use ExtensionLens\Report\Presentation\SummaryMarkdownReportRenderer;
use ExtensionLens\Report\QaReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use InvalidArgumentException;
use JsonException;
use LogicException;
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
    private readonly AiProviderFactoryInterface $aiProviderFactory;

    public function __construct(
        private readonly JsonReportRenderer $renderer,
        private readonly SourceAnalysisService $analysisService,
        private readonly ShopwareAnalyzer $shopwareAnalyzer,
        ?AiProviderFactoryInterface $aiProviderFactory = null,
        private readonly ?MarkdownReportRenderer $markdownRenderer = null,
        private readonly ?QaScenarioGenerator $qaScenarioGenerator = null,
    ) {
        $this->aiProviderFactory = $aiProviderFactory ?? new OpenAiProviderFactory();
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('target', InputArgument::REQUIRED, 'Path or identifier of the extension to report on.');
        $this->addOption('format', null, InputOption::VALUE_REQUIRED, 'Output format: json or markdown.', 'json');
        $this->addOption('view', null, InputOption::VALUE_REQUIRED, 'Markdown view: detail or summary.', 'detail');
        $this->addOption('platform', null, InputOption::VALUE_REQUIRED, 'Platform analysis mode: auto, shopware, or none.', 'auto');
        $this->addOption('semantic', null, InputOption::VALUE_REQUIRED, 'Semantic analysis mode: static, ai, or none.', 'none');
        $this->addOption('qa', null, InputOption::VALUE_REQUIRED, 'Manual QA recommendation mode: static or none.', 'none');
        $this->addOption('ai-provider', null, InputOption::VALUE_REQUIRED, 'AI provider (openai when semantic=ai).');
        $this->addOption('ai-model', null, InputOption::VALUE_REQUIRED, 'Provider model identifier; required for semantic=ai.');
        $this->addOption('ai-context', null, InputOption::VALUE_REQUIRED, 'AI context: facts-only or selected-source.', 'facts-only');
        $this->addOption('ai-max-excerpt-bytes', null, InputOption::VALUE_REQUIRED, 'Maximum bytes in each selected source excerpt.', '4096');
        $this->addOption('ai-max-excerpts', null, InputOption::VALUE_REQUIRED, 'Maximum selected source excerpts.', '24');
        $this->addOption('ai-max-request-bytes', null, InputOption::VALUE_REQUIRED, 'Maximum serialized provider request size.', '32768');
        $this->addOption('ai-timeout-seconds', null, InputOption::VALUE_REQUIRED, 'Provider transport timeout in seconds (1–180).', (string) AiRequest::DEFAULT_TIMEOUT_SECONDS);
        $this->addOption('ai-diagnostics', null, InputOption::VALUE_NONE, 'Write safe AI request diagnostics to stderr.');
        $this->addOption('allow-ai-transmission', null, InputOption::VALUE_NONE, 'Authorize sending the selected analysis context to the requested AI provider.');
        $this->addOption('ai-preview', null, InputOption::VALUE_NONE, 'Print an offline AI context preview without contacting a provider.');
        $this->addOption('ai-preview-context', null, InputOption::VALUE_NONE, 'Include the sanitized context payload in an offline preview for inspection.');
        $this->addOption('ai-max-output-tokens', null, InputOption::VALUE_REQUIRED, 'Maximum provider output tokens (16–16384).', '2048');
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
        if (!in_array($semanticMode, ['none', 'static', 'ai'], true)) {
            $this->writeDiagnostic($output, 'The semantic mode must be one of: none, static, ai.');
            return ExitCode::InvalidInput->value;
        }
        $qaMode = strtolower((string) $input->getOption('qa'));
        if (!in_array($qaMode, ['none', 'static'], true)) {
            $this->writeDiagnostic($output, 'The QA mode must be one of: static, none.');
            return ExitCode::InvalidInput->value;
        }
        $format = strtolower((string) $input->getOption('format'));
        if (!in_array($format, ['json', 'markdown'], true)) {
            $this->writeDiagnostic($output, 'The output format must be one of: json, markdown.');
            return ExitCode::InvalidInput->value;
        }
        $view = strtolower((string) $input->getOption('view'));
        if (!in_array($view, ['detail', 'summary'], true)) {
            $this->writeDiagnostic($output, 'The Markdown view must be one of: detail, summary.');
            return ExitCode::InvalidInput->value;
        }
        if ($view === 'summary' && $format !== 'markdown') {
            $this->writeDiagnostic($output, '--view=summary requires --format=markdown.');
            return ExitCode::InvalidInput->value;
        }
        $aiPreview = (bool) $input->getOption('ai-preview');
        $aiPreviewContext = (bool) $input->getOption('ai-preview-context');
        $allowAiTransmission = (bool) $input->getOption('allow-ai-transmission');
        $aiDiagnosticsRequested = (bool) $input->getOption('ai-diagnostics');
        if ($aiDiagnosticsRequested && $semanticMode !== 'ai') {
            $this->writeDiagnostic($output, '--ai-diagnostics requires --semantic=ai.');
            return ExitCode::InvalidInput->value;
        }
        if ($format === 'markdown' && $semanticMode === 'ai' && $aiPreviewContext) {
            $this->writeDiagnostic($output, '--ai-preview-context is available only with JSON output.');
            return ExitCode::InvalidInput->value;
        }
        if ($qaMode === 'static' && $aiPreviewContext) {
            $this->writeDiagnostic($output, '--ai-preview-context cannot be combined with --qa=static.');
            return ExitCode::InvalidInput->value;
        }
        if ($semanticMode !== 'ai' && ($aiPreview || $aiPreviewContext || $allowAiTransmission || $input->getOption('ai-provider') !== null || $input->getOption('ai-model') !== null)) {
            $this->writeDiagnostic($output, 'AI options require --semantic=ai.');
            return ExitCode::InvalidInput->value;
        }
        if ($view === 'summary' && $semanticMode === 'ai') {
            $this->writeDiagnostic($output, '--view=summary does not support AI mode. Use deterministic static analysis.');
            return ExitCode::InvalidInput->value;
        }
        $aiProviderName = strtolower((string) ($input->getOption('ai-provider') ?? ''));
        $aiModel = (string) ($input->getOption('ai-model') ?? '');
        try {
            $aiContextMode = AiContextMode::from(strtolower((string) $input->getOption('ai-context')));
        } catch (ValueError) {
            $this->writeDiagnostic($output, 'The AI context must be one of: facts-only, selected-source.');
            return ExitCode::InvalidInput->value;
        }
        if ($semanticMode === 'ai' && ($aiProviderName !== 'openai' || trim($aiModel) === '' || strlen($aiModel) > 128 || preg_match('/[\x00-\x1F\x7F]/', $aiModel) === 1)) {
            $this->writeDiagnostic($output, 'AI mode requires --ai-provider=openai and a valid --ai-model value.');
            return ExitCode::InvalidInput->value;
        }
        if ($aiPreview && $allowAiTransmission) {
            $this->writeDiagnostic($output, '--ai-preview cannot be combined with --allow-ai-transmission.');
            return ExitCode::InvalidInput->value;
        }
        if ($aiPreviewContext && !$aiPreview) {
            $this->writeDiagnostic($output, '--ai-preview-context requires --ai-preview.');
            return ExitCode::InvalidInput->value;
        }
        $limitValues = ['ai-max-excerpt-bytes' => 4096, 'ai-max-excerpts' => 24, 'ai-max-request-bytes' => 32768, 'ai-max-output-tokens' => 2048, 'ai-timeout-seconds' => AiRequest::DEFAULT_TIMEOUT_SECONDS];
        foreach (['ai-max-excerpt-bytes' => [1, 65536], 'ai-max-excerpts' => [0, 100], 'ai-max-request-bytes' => [4096, 1048576], 'ai-max-output-tokens' => [16, 16384], 'ai-timeout-seconds' => [1, AiRequest::MAX_TIMEOUT_SECONDS]] as $option => [$minimum, $maximum]) {
            $value = (string) $input->getOption($option);
            if (preg_match('/^(?:0|[1-9][0-9]*)$/', $value) !== 1 || (int) $value < $minimum || (int) $value > $maximum) {
                $this->writeDiagnostic($output, 'AI context limits must be valid integers within their documented ranges.');
                return ExitCode::InvalidInput->value;
            }
            $limitValues[$option] = (int) $value;
        }
        if ($semanticMode === 'ai' && !$aiPreview && !$allowAiTransmission) {
            $this->writeDiagnostic($output, 'AI mode requires explicit --allow-ai-transmission authorization.');
            return ExitCode::InvalidInput->value;
        }

        try {
            $result = $this->analysisService->analyze($target, $selection !== PlatformSelection::None);
        } catch (InvalidArgumentException $exception) {
            $this->writeDiagnostic($output, $exception->getMessage());

            return ExitCode::InvalidInput->value;
        }
        $platform = $this->shopwareAnalyzer->analyze($result, $selection);

        $report = new AdvancedPlatformReport($target, $result, $platform);
        $semanticReport = null;
        if ($semanticMode === 'static' || $semanticMode === 'ai') {
            $upstreamReport = $report->toArray();
            $input = (new ShopwareSemanticInputFactory())->create($result, $platform, $upstreamReport['analysis']['status']);
            $semanticReport = new SemanticReport($target, $result, $platform, (new SemanticAnalyzer())->analyze($input));
            $report = $semanticReport;
        }
        if ($semanticMode === 'ai') {
            $v5Report = $semanticReport->toArray();
            $maxRequestBytes = $limitValues['ai-max-request-bytes'];
            $contextLimits = new AiContextLimits($limitValues['ai-max-excerpt-bytes'], $limitValues['ai-max-excerpts'], max(256, intdiv($maxRequestBytes - 2048, 3)), 100, $maxRequestBytes, $limitValues['ai-max-output-tokens']);
            $timeoutSeconds = $limitValues['ai-timeout-seconds'];
            $service = new AiAnalysisService(new AiContextBuilder($contextLimits));
            if ($aiPreview) {
                $ai = $service->preview($v5Report, $result->ast->sourceIndex, $aiContextMode, $aiProviderName, $aiModel, $maxRequestBytes, $aiPreviewContext);
            } elseif ($result->status === AnalysisStatus::NotAnalyzed) {
                $ai = $service->analyze($v5Report, $result->ast->sourceIndex, $aiContextMode, $aiModel, null, true, $maxRequestBytes, $aiProviderName, $limitValues['ai-max-output-tokens'], $timeoutSeconds);
            } else {
                $contextProbe = (new AiContextBuilder($contextLimits))->build($v5Report, $result->ast->sourceIndex, $aiContextMode);
                if (!$contextProbe->hasUsefulContent()) {
                    $ai = $service->analyze($v5Report, $result->ast->sourceIndex, $aiContextMode, $aiModel, null, true, $maxRequestBytes, $aiProviderName, $limitValues['ai-max-output-tokens'], $timeoutSeconds);
                    $report = new AiReport($semanticReport, $ai);
                    if ($aiDiagnosticsRequested) {
                        $this->writeAiDiagnostics($output, (new AiDiagnosticsFormatter())->format($ai, $contextLimits, $timeoutSeconds));
                    }
                    $output->writeln($this->render($report, $format, $qaMode === 'static', $view), OutputInterface::OUTPUT_RAW);
                    return ExitCode::AnalysisFailed->value;
                }
                $apiKey = getenv('OPENAI_API_KEY');
                if (!is_string($apiKey) || trim($apiKey) === '') {
                    $this->writeDiagnostic($output, 'OPENAI_API_KEY is required for the explicitly authorized provider request.');
                    return ExitCode::InvalidInput->value;
                }
                try {
                    $provider = $this->aiProviderFactory->create($aiProviderName, $apiKey);
                } catch (InvalidArgumentException) {
                    $this->writeDiagnostic($output, 'OPENAI_API_KEY is not valid for this provider request.');
                    return ExitCode::InvalidInput->value;
                }
                $ai = $service->analyze($v5Report, $result->ast->sourceIndex, $aiContextMode, $aiModel, $provider, true, $maxRequestBytes, 'openai', $limitValues['ai-max-output-tokens'], $timeoutSeconds);
            }
            $report = new AiReport($semanticReport, $ai);
            if ($aiDiagnosticsRequested) {
                $this->writeAiDiagnostics($output, (new AiDiagnosticsFormatter())->format($ai, $contextLimits, $timeoutSeconds));
            }
            $rendered = $this->render($report, $format, $qaMode === 'static', $view);
            $output->writeln($rendered, OutputInterface::OUTPUT_RAW);
            if ($ai->status === 'FAILED') {
                return ExitCode::AiProviderFailed->value;
            }
            return $result->status === AnalysisStatus::NotAnalyzed || $ai->status === 'NOT_ANALYZED'
                ? ExitCode::AnalysisFailed->value
                : ExitCode::Success->value;
        }
        $output->writeln($this->render($report, $format, $qaMode === 'static', $view), OutputInterface::OUTPUT_RAW);

        return $result->status === AnalysisStatus::NotAnalyzed
            ? ExitCode::AnalysisFailed->value
            : ExitCode::Success->value;
    }

    private function writeDiagnostic(OutputInterface $output, string $message): void
    {
        $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
        $errorOutput->writeln($message);
    }

    private function writeAiDiagnostics(OutputInterface $output, string $diagnostics): void
    {
        $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
        $errorOutput->writeln($diagnostics, OutputInterface::OUTPUT_RAW);
    }

    private function render(AdvancedPlatformReport|SemanticReport|AiReport $report, string $format, bool $qa = false, string $view = 'detail'): string
    {
        $data = $report->toArray();
        if ($qa) {
            if ($this->qaScenarioGenerator === null) {
                throw new LogicException('QA generation rules were not configured.');
            }
            $data = (new QaReport($data, $this->qaScenarioGenerator->generate($data)))->toArray();
        }
        if ($format === 'markdown') {
            if ($view === 'summary') {
                return (new SummaryMarkdownReportRenderer())->renderReport($data);
            }
            return ($this->markdownRenderer ?? new MarkdownReportRenderer())->renderReport($data);
        }

        return $qa ? $this->renderer->renderReport($data) : $this->renderer->render($report);
    }
}
