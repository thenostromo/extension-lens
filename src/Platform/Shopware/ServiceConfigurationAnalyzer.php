<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;

/** Orchestrates XML, YAML, and PHP service declaration readers over the same source snapshots. */
final class ServiceConfigurationAnalyzer
{
    /** @param list<IndexedFile> $files
     *  @return array{services: list<array<string, mixed>>, configuration_files: list<array{path: string, type: string, status: string}>}
     */
    public function analyze(array $files, ShopwarePhpParser $parser, PlatformAnalysisContext $context): array
    {
        $xml = (new XmlServiceAnalyzer())->analyze($files, $context);
        $yaml = (new YamlServiceAnalyzer())->analyze($files, $context);
        $php = (new PhpServiceAnalyzer())->analyze($files, $parser, $context);
        $services = [...$xml['services'], ...$yaml['services'], ...$php['services']];
        $inventory = [...$xml['configuration_files'], ...$yaml['configuration_files'], ...$php['configuration_files']];
        foreach ($services as &$service) {
            $service['source_format'] ??= 'XML';
            $service['declaration_origin'] ??= 'Symfony services XML';
            $service['autowire'] ??= null;
            if (!array_key_exists('abstract', $service)) {
                $service['abstract'] = null;
            }
            if (!array_key_exists('autoconfigure', $service)) {
                $service['autoconfigure'] = null;
            }
        }
        unset($service);
        usort($services, static fn (array $a, array $b): int => [$a['path'], $a['id'], $a['source_format'], $a['line'] ?? 0, $a['fact_id']] <=> [$b['path'], $b['id'], $b['source_format'], $b['line'] ?? 0, $b['fact_id']]);
        usort($inventory, static fn (array $a, array $b): int => [$a['path'], $a['type']] <=> [$b['path'], $b['type']]);

        return ['services' => $services, 'configuration_files' => $inventory];
    }
}
