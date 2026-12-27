<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Report\Presentation\ReportPresentationInterface;
use JsonException;

final class JsonReportRenderer implements ReportPresentationInterface
{
    /** @throws JsonException */
    public function render(Report|SourceReport|PlatformReport|AdvancedPlatformReport|SemanticReport|AiReport $report): string
    {
        return json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $report @throws JsonException */
    public function renderReport(array $report): string
    {
        return json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
