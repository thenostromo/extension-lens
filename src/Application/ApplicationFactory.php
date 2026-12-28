<?php

declare(strict_types=1);

namespace ExtensionLens\Application;

use ExtensionLens\Ai\AiProviderFactoryInterface;
use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Cli\AnalyzeCommand;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareQaScenarioRules;
use ExtensionLens\Qa\QaScenarioGenerator;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\Presentation\MarkdownReportRenderer;
use ExtensionLens\Source\ScanLimits;
use ExtensionLens\Source\SourceScanner;

final class ApplicationFactory
{
    public function __construct(
        private readonly ?AiProviderFactoryInterface $aiProviderFactory = null,
        private readonly ?ScanLimits $scanLimits = null,
    ) {
    }

    public function create(): ExtensionLensApplication
    {
        $application = new ExtensionLensApplication('ExtensionLens', '0.1.0');
        $application->setAutoExit(false);
        $limits = $this->scanLimits ?? new ScanLimits();
        $analysisService = new SourceAnalysisService(new SourceScanner($limits), new PhpAstAnalyzer($limits), new EvidenceValidator());
        $application->addCommand(new AnalyzeCommand(new JsonReportRenderer(), $analysisService, new ShopwareAnalyzer(), $this->aiProviderFactory, new MarkdownReportRenderer(), new QaScenarioGenerator(new ShopwareQaScenarioRules())));

        return $application;
    }
}
