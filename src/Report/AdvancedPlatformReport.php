<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Platform\Shopware\PlatformAnalysisResult;

/** Version 4 adds evidence-linked Shopware integration point records to the accepted v3 base. */
final readonly class AdvancedPlatformReport
{
    public function __construct(private string $target, private SourceAnalysisResult $source, private PlatformAnalysisResult $platform)
    {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $report = (new PlatformReport($this->target, $this->source, $this->platform))->toArrayForAdvancedReport();
        $report['schema_version'] = '4.0.0';
        $report['analysis']['stage'] = $this->platform->selection->value === 'none' ? 'SOURCE_INDEX' : 'SHOPWARE_INTEGRATION_ANALYSIS';
        $report['platform']['routes'] = $this->platform->routes;
        $report['platform']['route_imports'] = $this->platform->routeImports;
        $report['platform']['scheduled_task_handlers'] = $this->platform->scheduledTaskHandlers;
        $report['platform']['services'] = array_map(static function (array $service): array {
            foreach ($service['tags'] as &$tag) {
                $tag['attributes'] = (object) $tag['attributes'];
            }
            unset($tag);
            return $service;
        }, $this->platform->services);
        $report['platform']['subscribers'] = $this->platform->subscribers;
        $report['platform']['commands'] = $this->platform->commands;
        $report['platform']['scheduled_tasks'] = $this->platform->scheduledTasks;
        $report['platform']['migrations'] = $this->platform->migrations;
        $report['platform']['dal'] = $this->platform->dal;
        $report['platform']['lifecycle'] = $this->platform->lifecycle;

        return $report;
    }
}
