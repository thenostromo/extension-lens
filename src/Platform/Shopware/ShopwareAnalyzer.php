<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Source\IndexedFile;

/** Orchestrates cohesive Shopware analyzers over scanner-owned source snapshots. */
final readonly class ShopwareAnalyzer
{
    public function __construct(private EvidenceValidator $evidenceValidator = new EvidenceValidator())
    {
    }

    public function analyze(SourceAnalysisResult $source, PlatformSelection $selection): PlatformAnalysisResult
    {
        if ($selection === PlatformSelection::None) {
            return new PlatformAnalysisResult($selection, ['status' => 'NOT_REQUESTED', 'indicators' => [], 'missing' => [], 'fact_ids' => [], 'coverage_complete' => true], ['package_name' => null, 'declared_version' => null, 'plugin_class' => null, 'compatibility' => [], 'dependencies' => [], 'labels' => [], 'fact_ids' => []], [], [], [], [], [], [], [], [], false);
        }

        $context = new PlatformAnalysisContext(
            max(0, $source->limits->maxFacts - count($source->ast->facts)),
            max(0, $source->limits->maxUnresolved - count($source->ast->unresolved)),
        );
        $files = $source->ast->sourceIndex->files;
        $composer = $this->findFile($files, 'composer.json');
        $metadata = (new ComposerMetadataAnalyzer())->analyze($composer, $context);
        $parser = new ShopwarePhpParser();
        $detection = (new PlatformDetectionAnalyzer())->analyze($source, $metadata, $context, $parser);
        $shouldAnalyze = $selection === PlatformSelection::Shopware
            || $detection['indicators'] !== []
            || !$detection['coverage_complete'];
        $services = [];
        $configurationFiles = [];
        $configuration = [];
        $subscribers = [];
        $systemConfigAccesses = [];
        $integrationPoints = ['routes' => [], 'route_imports' => [], 'scheduled_task_handlers' => [], 'commands' => [], 'scheduled_tasks' => [], 'migrations' => [], 'dal' => [], 'lifecycle' => []];
        if ($shouldAnalyze) {
            $serviceResult = (new ServiceConfigurationAnalyzer())->analyze($files, $parser, $context);
            $services = $serviceResult['services'];
            $configurationFiles = $serviceResult['configuration_files'];
            $configuration = (new PluginConfigurationAnalyzer())->analyze($files, $context);
            $subscribers = (new EventSubscriberAnalyzer())->analyze($files, $services, $parser, $context);
            $systemConfigAccesses = (new SystemConfigAccessAnalyzer())->analyze($files, $parser, $context);
            $integrationPoints = (new IntegrationPointAnalyzer())->analyze($files, $services, $parser, $context);
        }
        usort($configurationFiles, static fn (array $a, array $b): int => [$a['path'], $a['type']] <=> [$b['path'], $b['type']]);
        foreach ($configurationFiles as &$configurationFile) {
            if ($configurationFile['type'] === 'XML' && ($sourceFile = $this->findFile($files, $configurationFile['path'])) !== null && $sourceFile->size === 0) {
                $configurationFile['status'] = 'MALFORMED_OR_REJECTED';
            }
            foreach ($context->unresolved() as $reference) {
                if ($reference->path === $configurationFile['path'] && in_array($reference->kind, ['MALFORMED_XML', 'XML_DTD_OR_ENTITY_REJECTED', 'UNSUPPORTED_XML_ENCODING', 'UNSUPPORTED_SERVICE_DOCUMENT_STRUCTURE', 'UNSUPPORTED_PLUGIN_CONFIG_STRUCTURE'], true)) {
                    $configurationFile['status'] = 'MALFORMED_OR_REJECTED';
                    break;
                }
            }
        }
        unset($configurationFile);
        if ($context->limitExceeded()) {
            $detection['status'] = 'INCOMPLETE';
            $detection['missing'][] = 'PLATFORM_OUTPUT_LIMIT_REACHED';
            $detection['missing'] = array_values(array_unique($detection['missing']));
            $detection['indicators'] = array_values(array_filter(
                $detection['indicators'],
                static fn (string $indicator): bool => isset($detection['fact_ids'][$indicator])
                    || ($indicator === 'SHOPWARE_PLUGIN_INHERITANCE' && array_any(array_keys($detection['fact_ids']), static fn (string $key): bool => str_starts_with($key, 'SHOPWARE_PLUGIN_INHERITANCE:'))),
            ));
        }
        $contextFacts = $context->facts();
        usort($contextFacts, static fn ($a, $b): int => strcmp($a->id, $b->id));
        $evidence = $context->evidence();
        $unresolved = $context->unresolved();
        usort($evidence, static fn ($a, $b): int => [$a->path, $a->startLine, $a->id] <=> [$b->path, $b->startLine, $b->id]);
        usort($unresolved, static fn ($a, $b): int => [$a->path, $a->line, $a->kind] <=> [$b->path, $b->line, $b->kind]);
        $this->evidenceValidator->validate($source->ast->sourceIndex, [...$source->ast->evidence, ...$evidence], [...$source->ast->facts, ...$contextFacts], [...$source->ast->unresolved, ...$unresolved]);
        $publicMetadata = $this->evidenceBackedMetadata($metadata);

        $result = new PlatformAnalysisResult(
            $selection,
            $detection,
            $publicMetadata,
            $services,
            $subscribers,
            $configuration,
            $systemConfigAccesses,
            $configurationFiles,
            $contextFacts,
            $evidence,
            $unresolved,
            $context->limitExceeded(),
            $integrationPoints['routes'],
            $integrationPoints['route_imports'],
            $integrationPoints['scheduled_task_handlers'],
            $integrationPoints['commands'],
            $integrationPoints['scheduled_tasks'],
            $integrationPoints['migrations'],
            $integrationPoints['dal'],
            $integrationPoints['lifecycle'],
        );
        (new PlatformAnalysisIntegrityValidator())->validate($result);

        return $result;
    }

    /** @param array<string, mixed> $metadata
     *  @return array{package_name: ?string, declared_version: ?string, plugin_class: ?string, compatibility: array<string, string>, dependencies: array<string, string>, labels: array<string, string>, fact_ids: array<string, string>}
     */
    private function evidenceBackedMetadata(array $metadata): array
    {
        $factIds = is_array($metadata['fact_ids'] ?? null) ? $metadata['fact_ids'] : [];
        $dependencies = [];
        foreach (is_array($metadata['dependencies'] ?? null) ? $metadata['dependencies'] : [] as $package => $constraint) {
            if (is_string($package) && is_string($constraint) && isset($factIds['dependency:' . $package])) {
                $dependencies[$package] = $constraint;
            }
        }
        $labels = [];
        foreach (is_array($metadata['labels'] ?? null) ? $metadata['labels'] : [] as $locale => $label) {
            if (is_string($locale) && is_string($label) && isset($factIds['label:' . $locale])) {
                $labels[$locale] = $label;
            }
        }
        $filteredFactIds = [];
        foreach ($factIds as $key => $id) {
            if (is_string($key) && is_string($id)) {
                $filteredFactIds[$key] = $id;
            }
        }

        return [
            'package_name' => isset($filteredFactIds['name']) && is_string($metadata['name'] ?? null) ? $metadata['name'] : null,
            'declared_version' => isset($filteredFactIds['version']) && is_string($metadata['version'] ?? null) ? $metadata['version'] : null,
            'plugin_class' => isset($filteredFactIds['plugin_class']) && is_string($metadata['plugin_class'] ?? null) ? $metadata['plugin_class'] : null,
            'compatibility' => isset($dependencies['shopware/core']) ? ['shopware/core' => $dependencies['shopware/core']] : [],
            'dependencies' => $dependencies,
            'labels' => $labels,
            'fact_ids' => $filteredFactIds,
        ];
    }

    /** @param list<IndexedFile> $files */
    private function findFile(array $files, string $path): ?IndexedFile
    {
        foreach ($files as $file) {
            if ($file->path === $path) {
                return $file;
            }
        }

        return null;
    }
}
