<?php

declare(strict_types=1);

namespace ExtensionLens\Application;

use ExtensionLens\Cli\AnalyzeCommand;
use ExtensionLens\Report\JsonReportRenderer;
use Symfony\Component\Console\Application;

final class ApplicationFactory
{
    public function create(): Application
    {
        $application = new Application('ExtensionLens', '0.1.0');
        $application->setAutoExit(false);
        $application->addCommand(new AnalyzeCommand(new JsonReportRenderer()));

        return $application;
    }
}
