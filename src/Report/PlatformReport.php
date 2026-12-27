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
        return $this->build(false);
    }

    /**
     * Builds the unchanged v3 base projection for AdvancedPlatformReport without exposing it as
     * a valid standalone v3 serialization of an advanced result.
     *
     * @return array<string, mixed>
     */
    public function toArrayForAdvancedReport(): array
    {
        return $this->build(true);
    }

    /** @return array<string, mixed> */
    private function build(bool $forAdvancedReport): array
    {
        if (!$forAdvancedReport && $this->hasAdvancedFindings()) {
            throw new LogicException('Advanced platform findings require report contract 4.0.0.');
        }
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
        $services = array_values(array_filter($this->platform->services, static fn (array $service): bool => is_int($service['line'] ?? null) && (($service['source_format'] ?? 'XML') === 'XML')));
        $services = array_map(static function (array $service): array {
            $service['tags'] = array_map(static function (array $tag): array {
                $tag['attributes'] = (object) $tag['attributes'];
                return $tag;
            }, array_values(array_filter($service['tags'], static fn (array $tag): bool => is_int($tag['line'] ?? null))));
            return array_intersect_key($service, array_fill_keys(['id', 'class', 'arguments', 'tags', 'decorates', 'decoration_priority', 'path', 'line', 'fact_id', 'kind', 'alias_target', 'factory', 'autoconfigure', 'registration_fact_ids', 'registration_declarations'], true));
        }, $services);
        $subscribers = array_map(static function (array $subscriber): array {
            $subscriber['service_declarations'] = array_values(array_filter($subscriber['service_declarations'], static fn (array $item): bool => is_int($item['line'] ?? null)));
            $subscriber['registration_declarations'] = array_values(array_filter($subscriber['registration_declarations'], static fn (array $item): bool => is_int($item['line'] ?? null)));
            return $subscriber;
        }, $this->platform->subscribers);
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
                'subscribers' => $subscribers,
                'configuration' => $configuration,
                'system_config_accesses' => $this->platform->systemConfigAccesses,
                'configuration_files' => $this->platform->configurationFiles,
            ],
            'evidence' => array_map(static fn ($item): array => $item->toArray(), $evidence),
            'facts' => array_map(static fn ($item): array => $item->toArray(), $facts),
            'unresolved' => array_map(static fn ($item): array => $item->toArray(), $unresolved),
        ];
    }

    private function hasAdvancedFindings(): bool
    {
        foreach ($this->platform->services as $service) {
            if (($service['source_format'] ?? 'XML') !== 'XML' || ($service['autowire'] ?? null) !== null) {
                return true;
            }
        }
        return $this->platform->routes !== []
            || $this->platform->routeImports !== []
            || $this->platform->scheduledTaskHandlers !== []
            || $this->platform->commands !== []
            || $this->platform->scheduledTasks !== []
            || $this->platform->migrations !== []
            || $this->platform->dal !== []
            || $this->platform->lifecycle !== [];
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
        $serviceTagOwners = [];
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
            foreach ($service['registration_fact_ids'] as $factId) {
                $records[] = [$factId, null, null];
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
        foreach ([$this->platform->routes, $this->platform->routeImports, $this->platform->scheduledTaskHandlers, $this->platform->commands, $this->platform->scheduledTasks, $this->platform->migrations, $this->platform->dal, $this->platform->lifecycle] as $group) {
            foreach ($group as $record) {
                $records[] = [$record['fact_id'] ?? '', null, null];
                foreach ($record['fields'] ?? [] as $field) {
                    $records[] = [$field['fact_id'] ?? '', null, null];
                }
                foreach ($record['handler_fact_ids'] ?? [] as $factId) {
                    $records[] = [$factId, null, null];
                }
                if (is_string($record['service_tag_fact_id'] ?? null)) {
                    $records[] = [$record['service_tag_fact_id'], null, null];
                }
            }
        }
        $evidence = [];
        foreach ([...$this->source->ast->evidence, ...$this->platform->evidence] as $item) {
            $evidence[$item->id] = $item;
        }
        foreach ($records as [$factId, $path, $line]) {
            $fact = $facts[$factId] ?? null;
            $item = $fact === null ? null : ($evidence[$fact->evidenceId] ?? null);
            if ($item === null || ($path !== null && ($item->path !== $path || ($line !== null && ($line < $item->startLine || $line > $item->endLine))))) {
                throw new LogicException('Platform records must link to facts with matching source evidence.');
            }
        }

        foreach ($this->platform->services as $service) {
            $declaration = $facts[$service['fact_id'] ?? ''] ?? null;
            if ($declaration === null || !in_array($declaration->kind, ['SERVICE_DECLARATION', 'SERVICE_ALIAS_DECLARATION'], true)) {
                throw new LogicException('Service records must link to service declaration facts.');
            }
            foreach ($service['tags'] as $tag) {
                $tagFact = $facts[$tag['fact_id'] ?? ''] ?? null;
                $sourceService = $tagFact?->details['service_id'] ?? null;
                if ($tagFact === null || $tagFact->kind !== 'SERVICE_TAG_DECLARATION' || ($sourceService !== $service['id'] && $sourceService !== '')) {
                    throw new LogicException('Service tag references must point to a matching service tag declaration.');
                }
                $serviceTagOwners[$tagFact->id][$service['class'] ?? $service['id']] = true;
            }
            foreach ($service['registration_fact_ids'] as $factId) {
                $registration = $facts[$factId] ?? null;
                if ($registration === null || !in_array($registration->kind, ['SERVICE_TAG_DECLARATION', 'SERVICE_AUTOCONFIGURATION'], true)) {
                    throw new LogicException('Service registration references must point to registration declaration facts.');
                }
                $registrationEvidence = $evidence[$registration->evidenceId] ?? null;
                if ($registrationEvidence === null || $registrationEvidence->path !== $service['path']) {
                    throw new LogicException('Service registration facts must cite the declaration source file.');
                }
            }
        }

        foreach ([
            [$this->platform->commands, 'class'],
            [$this->platform->scheduledTasks, 'task_class'],
            [$this->platform->scheduledTaskHandlers, 'handler_class'],
            [$this->platform->dal, 'class'],
        ] as [$group, $ownerKey]) {
            foreach ($group as $record) {
                $tagFactId = $record['service_tag_fact_id'] ?? null;
                if (is_string($tagFactId)) {
                    $tagFact = $facts[$tagFactId] ?? null;
                    if ($tagFact === null || $tagFact->kind !== 'SERVICE_TAG_DECLARATION' || !isset($serviceTagOwners[$tagFactId][$record[$ownerKey] ?? ''])) {
                        throw new LogicException('Integration service tag references must point to the matching class service declaration.');
                    }
                }
            }
        }
    }
}
