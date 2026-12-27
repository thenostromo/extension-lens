<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use JsonException;

final class JsonReportRenderer
{
    /** @throws JsonException */
    public function render(Report|SourceReport|PlatformReport|AdvancedPlatformReport|SemanticReport|AiReport $report): string
    {
        return json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
