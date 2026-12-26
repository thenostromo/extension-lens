<?php

declare(strict_types=1);

namespace ExtensionLens\Application;

use ExtensionLens\Cli\AnalyzeCommand;
use ExtensionLens\Report\JsonReportRenderer;

final class ApplicationFactory
{
    public function create(): ExtensionLensApplication
    {
        $application = new ExtensionLensApplication('ExtensionLens', '0.1.0');
        $application->setAutoExit(false);
        $application->addCommand(new AnalyzeCommand(new JsonReportRenderer()));

        return $application;
    }
}
