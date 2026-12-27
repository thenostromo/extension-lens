<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Platform\Shopware\PlatformAnalysisResult;
use ExtensionLens\Semantic\SemanticAnalysisResult;
use ExtensionLens\Semantic\SemanticIntegrityValidator;

/** Contract 5 report adds derived semantic observations without changing direct facts. */
final readonly class SemanticReport
{
    public function __construct(
        private string $target,
        private SourceAnalysisResult $source,
        private PlatformAnalysisResult $platform,
        private SemanticAnalysisResult $semantic,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $report = (new AdvancedPlatformReport($this->target, $this->source, $this->platform))->toArray();
        (new SemanticIntegrityValidator())->validate(
            $this->semantic,
            array_column($report['facts'], 'id'),
            $report['analysis']['status'],
        );
        $report['schema_version'] = '5.0.0';
        $report['analysis']['stage'] = 'SEMANTIC_ANALYSIS';
        if ($report['analysis']['status'] !== AnalysisStatus::NotAnalyzed->value && $this->semantic->status === 'PARTIAL') {
            $report['analysis']['status'] = AnalysisStatus::Partial->value;
            $report['analysis']['message'] = 'Semantic observations were derived from the supported static subset with declared limitations.';
        }
        $report['semantic'] = $this->semantic->toArray();

        return $report;
    }
}
