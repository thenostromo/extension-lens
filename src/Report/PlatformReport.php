<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\Shopware\PlatformAnalysisResult;
use LogicException;

/** Version 3 report combines source-index results with evidence-backed platform declarations. */
final readonly class PlatformReport
{
    public function __construct(
        private string $target,
        private SourceAnalysisResult $source,
        private PlatformAnalysisResult $platform,
        private EvidenceValidator $evidenceValidator = new EvidenceValidator(),
    ) {
        $this->evidenceValidator->validate(
            $source->ast->sourceIndex,
            [...$source->ast->evidence, ...$platform->evidence],
            [...$source->ast->facts, ...$platform->facts],
            [...$source->ast->unresolved, ...$platform->unresolved],
        );
        $this->validatePlatformFactLinks();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $facts = [...$this->source->ast->facts, ...$this->platform->facts];
        $evidence = [...$this->source->ast->evidence, ...$this->platform->evidence];
        $unresolved = [...$this->source->ast->unresolved, ...$this->platform->unresolved];
        usort($facts, static fn ($a, $b): int => strcmp($a->id, $b->id));
        usort($evidence, static fn ($a, $b): int => [$a->path, $a->startLine, $a->id] <=> [$b->path, $b->startLine, $b->id]);
        usort($unresolved, static fn ($a, $b): int => [$a->path, $a->line, $a->kind] <=> [$b->path, $b->line, $b->kind]);
        $status = $this->source->status === AnalysisStatus::NotAnalyzed
            ? AnalysisStatus::NotAnalyzed
            : (($this->source->status === AnalysisStatus::Partial || $this->platform->unresolved !== [] || $this->platform->limitExceeded || $this->hasUnsupportedConfiguration()) ? AnalysisStatus::Partial : AnalysisStatus::Complete);
        $coverage = $this->source->coverage;
        $coverage['facts'] = count($facts);
        $coverage['unresolved_references'] = count($unresolved);
        $coverage['platform_facts'] = count($this->platform->facts);
        $coverage['platform_unresolved'] = count($this->platform->unresolved);
        $coverage['configuration_files'] = count($this->platform->configurationFiles);
        $coverage['platform_limit_issues'] = $this->platform->limitExceeded ? 1 : 0;
        $metadata = $this->platform->metadata;
        foreach (array_keys($metadata['dependencies']) as $package) {
            if (!isset($metadata['fact_ids']['dependency:' . $package])) {
                unset($metadata['dependencies'][$package], $metadata['compatibility'][$package]);
            }
        }
        foreach (array_keys($metadata['labels']) as $locale) {
            if (!isset($metadata['fact_ids']['label:' . $locale])) {
                unset($metadata['labels'][$locale]);
            }
        }
        foreach (['name' => 'package_name', 'version' => 'declared_version', 'plugin_class' => 'plugin_class'] as $factKey => $valueKey) {
            if (!isset($metadata['fact_ids'][$factKey])) {
                $metadata[$valueKey] = null;
            }
        }
        foreach (['compatibility', 'dependencies', 'labels', 'fact_ids'] as $mapKey) {
            $metadata[$mapKey] = (object) $metadata[$mapKey];
        }
        $detection = $this->platform->detection;
        $detection['fact_ids'] = (object) $detection['fact_ids'];
        $services = array_map(static function (array $service): array {
            $service['tags'] = array_map(static function (array $tag): array {
                $tag['attributes'] = (object) $tag['attributes'];
                return $tag;
            }, $service['tags']);
            return $service;
        }, $this->platform->services);
        $configuration = array_map(static function (array $field): array {
            $field['labels'] = (object) $field['labels'];
            return $field;
        }, $this->platform->configuration);

        return [
            'schema_version' => '3.0.0',
            'product' => 'ExtensionLens',
            'target' => $this->target,
            'analysis' => [
                'stage' => $this->platform->selection->value === 'none' ? 'SOURCE_INDEX' : 'PLATFORM_ANALYSIS',
                'status' => $status->value,
                'message' => $status === AnalysisStatus::Complete
                    ? ($this->platform->selection->value === 'none' ? 'Source indexing and supported PHP AST extraction completed within the declared policy.' : 'Source and selected platform declarations were analyzed within the supported static subset.')
                    : ($status === AnalysisStatus::Partial ? 'Useful results were produced with parsing or static-analysis limitations.' : 'No supported source files were indexed.'),
            ],
            'coverage' => $coverage,
            'source_index' => $this->source->ast->sourceIndex->toArray(),
            'platform' => [
                'selection' => $this->platform->selection->value,
                'detection' => $detection,
                'plugin_metadata' => $metadata,
                'services' => $services,
                'subscribers' => $this->platform->subscribers,
                'configuration' => $configuration,
                'system_config_accesses' => $this->platform->systemConfigAccesses,
                'configuration_files' => $this->platform->configurationFiles,
            ],
            'evidence' => array_map(static fn ($item): array => $item->toArray(), $evidence),
            'facts' => array_map(static fn ($item): array => $item->toArray(), $facts),
            'unresolved' => array_map(static fn ($item): array => $item->toArray(), $unresolved),
        ];
    }

    private function hasUnsupportedConfiguration(): bool
    {
        foreach ($this->platform->configurationFiles as $file) {
            if (str_starts_with($file['status'], 'UNSUPPORTED_') || str_starts_with($file['status'], 'MALFORMED_')) {
                return true;
            }
        }

        return false;
    }

    private function validatePlatformFactLinks(): void
    {
        $facts = [];
        foreach ([...$this->source->ast->facts, ...$this->platform->facts] as $fact) {
            $facts[$fact->id] = $fact;
        }
        $records = [];
        foreach ($this->platform->metadata['fact_ids'] as $factId) {
            $records[] = [$factId, null, null];
        }
        foreach ($this->platform->detection['fact_ids'] as $factId) {
            $records[] = [$factId, null, null];
        }
        foreach ($this->platform->services as $service) {
            $records[] = [$service['fact_id'] ?? '', $service['path'] ?? null, $service['line'] ?? null];
            foreach ($service['tags'] as $tag) {
                if (is_string($tag['fact_id'] ?? null)) {
                    $records[] = [$tag['fact_id'], $tag['path'], $tag['line']];
                }
            }
            foreach ($service['registration_declarations'] as $registration) {
                $records[] = [$registration['fact_id'], $registration['path'], $registration['line']];
            }
        }
        foreach ($this->platform->subscribers as $subscriber) {
            $records[] = [$subscriber['fact_id'] ?? '', $subscriber['path'] ?? null, $subscriber['line'] ?? null];
            foreach ($subscriber['service_declarations'] as $declaration) {
                $records[] = [$declaration['fact_id'], $declaration['path'], $declaration['line']];
            }
            foreach ($subscriber['registration_declarations'] as $registration) {
                $records[] = [$registration['fact_id'], $registration['path'], $registration['line']];
            }
            foreach ($subscriber['subscriptions'] as $subscription) {
                $records[] = [$subscription['fact_id'] ?? '', $subscription['path'] ?? null, $subscription['line'] ?? null];
            }
        }
        foreach ($this->platform->configuration as $field) {
            $records[] = [$field['fact_id'] ?? '', $field['path'] ?? null, $field['line'] ?? null];
        }
        foreach ($this->platform->systemConfigAccesses as $access) {
            $records[] = [$access['fact_id'], $access['path'], $access['line']];
        }
        $evidence = [];
        foreach ([...$this->source->ast->evidence, ...$this->platform->evidence] as $item) {
            $evidence[$item->id] = $item;
        }
        foreach ($records as [$factId, $path, $line]) {
            $fact = $facts[$factId] ?? null;
            $item = $fact === null ? null : ($evidence[$fact->evidenceId] ?? null);
            if ($item === null || ($path !== null && ($item->path !== $path || $line < $item->startLine || $line > $item->endLine))) {
                throw new LogicException('Platform records must link to facts with matching source evidence.');
            }
        }
    }
}
