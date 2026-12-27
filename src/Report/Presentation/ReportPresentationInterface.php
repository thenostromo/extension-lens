<?php

declare(strict_types=1);

namespace ExtensionLens\Report\Presentation;

/** Converts validated report data into a human-facing representation. */
interface ReportPresentationInterface
{
    /** @param array<string, mixed> $report */
    public function renderReport(array $report): string;
}
