<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;

/** Extracts literal Composer metadata while keeping source evidence tied to the correct JSON object. */
final class ComposerMetadataAnalyzer
{
    /**
     * @return array{name: ?string, version: ?string, type: ?string, plugin_class: ?string, compatibility: array<string, string>, dependencies: array<string, string>, labels: array<string, string>, fact_ids: array<string, string>, composer_present: bool, composer_readable: bool}
     */
    public function analyze(?IndexedFile $file, PlatformAnalysisContext $context): array
    {
        $metadata = ['name' => null, 'version' => null, 'type' => null, 'plugin_class' => null, 'compatibility' => [], 'dependencies' => [], 'labels' => [], 'fact_ids' => [], 'composer_present' => $file !== null, 'composer_readable' => $file === null];
        if ($file === null) {
            return $metadata;
        }
        try {
            $decoded = json_decode($file->sourceBytes(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $context->addMetadataUnresolved('INVALID_COMPOSER_JSON', $file, 1, 'composer.json could not be decoded as JSON.');

            return $metadata;
        }
        if (!is_array($decoded) || array_is_list($decoded)) {
            $context->addMetadataUnresolved('INVALID_COMPOSER_JSON_SHAPE', $file, 1, 'composer.json root must be a JSON object.');

            return $metadata;
        }
        $metadata['composer_readable'] = true;
        foreach (['name', 'version', 'type'] as $key) {
            $metadata[$key] = is_string($decoded[$key] ?? null) ? $decoded[$key] : null;
            if ($metadata[$key] !== null && trim($metadata[$key]) !== '') {
                $range = (new JsonSourceLocator())->propertyRange($file->sourceBytes(), $key);
                if ($range === null) {
                    $context->addMetadataUnresolved('COMPOSER_EVIDENCE_LOCATION_UNAVAILABLE', $file, 1, 'The decoded Composer property has no unambiguous source range.');
                    continue;
                }
                $fact = $context->addFact(match ($key) {
                    'name' => 'COMPOSER_PACKAGE_NAME',
                    'version' => 'DECLARED_VERSION',
                    default => 'COMPOSER_PACKAGE_TYPE',
                }, $metadata[$key], $file, $range['start_line'], $range['end_line']);
                if ($fact !== null) {
                    $metadata['fact_ids'][$key] = $fact->id;
                }
            }
        }
        $extra = is_array($decoded['extra'] ?? null) ? $decoded['extra'] : [];
        $metadata['plugin_class'] = is_string($extra['shopware-plugin-class'] ?? null) ? $extra['shopware-plugin-class'] : null;
        if ($metadata['plugin_class'] !== null && trim($metadata['plugin_class']) !== '') {
            $range = (new JsonSourceLocator())->propertyRange($file->sourceBytes(), 'extra', 'shopware-plugin-class');
            $fact = $range === null ? null : $context->addFact('SHOPWARE_PLUGIN_CLASS_DECLARATION', $metadata['plugin_class'], $file, $range['start_line'], $range['end_line']);
            if ($range === null) {
                $context->addMetadataUnresolved('COMPOSER_EVIDENCE_LOCATION_UNAVAILABLE', $file, 1, 'The decoded plugin class has no unambiguous source range.');
            }
            if ($fact !== null) {
                $metadata['fact_ids']['plugin_class'] = $fact->id;
            }
        }
        $require = is_array($decoded['require'] ?? null) ? $decoded['require'] : [];
        foreach ($require as $package => $constraint) {
            if (!is_string($package) || !is_string($constraint)) {
                continue;
            }
            $metadata['dependencies'][$package] = $constraint;
            $range = (new JsonSourceLocator())->propertyRange($file->sourceBytes(), 'require', $package);
            $fact = $range === null ? null : $context->addFact('COMPOSER_DEPENDENCY', $package . ' ' . $constraint, $file, $range['start_line'], $range['end_line']);
            if ($range === null) {
                $context->addMetadataUnresolved('COMPOSER_EVIDENCE_LOCATION_UNAVAILABLE', $file, 1, 'The decoded dependency has no unambiguous source range.');
            }
            if ($fact !== null) {
                $metadata['fact_ids']['dependency:' . $package] = $fact->id;
            }
        }
        if (isset($metadata['dependencies']['shopware/core'])) {
            $metadata['compatibility']['shopware/core'] = $metadata['dependencies']['shopware/core'];
        }
        $labels = $extra['label'] ?? $extra['labels'] ?? [];
        if (is_array($labels)) {
            foreach ($labels as $locale => $label) {
                if (!is_string($locale) || !is_string($label)) {
                    continue;
                }
                $metadata['labels'][$locale] = $label;
                $labelPath = isset($extra['label']) ? ['extra', 'label', $locale] : ['extra', 'labels', $locale];
                $range = (new JsonSourceLocator())->propertyRange($file->sourceBytes(), ...$labelPath);
                $fact = $range === null ? null : $context->addFact('PLUGIN_LABEL', 'label:' . $locale, $file, $range['start_line'], $range['end_line'], details: ['value' => $label]);
                if ($range === null) {
                    $context->addMetadataUnresolved('COMPOSER_EVIDENCE_LOCATION_UNAVAILABLE', $file, 1, 'The decoded label has no unambiguous source range.');
                }
                if ($fact !== null) {
                    $metadata['fact_ids']['label:' . $locale] = $fact->id;
                }
            }
        }

        return $metadata;
    }
}
