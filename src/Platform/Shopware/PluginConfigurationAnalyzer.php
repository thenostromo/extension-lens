<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use DOMElement;
use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;

/** Extracts the public shape of supported Shopware configuration fields without exposing defaults. */
final class PluginConfigurationAnalyzer
{
    /** @param list<IndexedFile> $files
     *  @return list<array<string, mixed>>
     */
    public function analyze(array $files, PlatformAnalysisContext $context): array
    {
        $result = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Xml || !$this->isConfigurationPath($file->path)) {
                continue;
            }
            $document = ShopwareXml::load($file, $context);
            $root = $document?->documentElement;
            if (!$root instanceof DOMElement || $root->localName !== 'config' || !in_array($root->namespaceURI, [null, '', 'http://www.shopware.com/schemas/config'], true)) {
                if ($document !== null) {
                    $context->addUnresolved('UNSUPPORTED_PLUGIN_CONFIG_STRUCTURE', $file, max(1, $root?->getLineNo() ?? 1), 'Shopware config XML must have a config root with card and input-field elements.');
                }

                continue;
            }
            foreach (ShopwareXml::childElements($root, 'card') as $card) {
                foreach (ShopwareXml::childElements($card, 'input-field') as $field) {
                    $nameNode = ShopwareXml::childElement($field, 'name');
                    $name = trim($nameNode === null ? '' : $nameNode->textContent);
                    $line = max(1, $nameNode?->getLineNo() ?? $field->getLineNo());
                    if ($name === '') {
                        $context->addUnresolved('CONFIGURATION_FIELD_WITHOUT_NAME', $file, $line, 'Configuration input-field has no literal child name.');
                        continue;
                    }
                    $type = trim($field->getAttribute('type'));
                    if ($type === '') {
                        $typeNode = ShopwareXml::childElement($field, 'type');
                        $type = trim($typeNode === null ? '' : $typeNode->textContent);
                    }
                    $type = $type === '' || str_contains($type, '%') || str_contains($type, '$') ? null : $type;
                    $labels = [];
                    foreach (ShopwareXml::childElements($field, 'label') as $labelNode) {
                        $labels[$labelNode->getAttribute('lang') ?: 'default'] = trim($labelNode->textContent);
                    }
                    $hasDefault = ShopwareXml::childElement($field, 'defaultValue') !== null;
                    $endLine = max($line, $field->getLineNo());
                    foreach ($field->childNodes as $child) {
                        if ($child instanceof DOMElement) {
                            $endLine = max($endLine, $child->getLineNo());
                        }
                    }
                    $fact = $context->addFact('PLUGIN_CONFIGURATION_FIELD', $name, $file, $line, $endLine, ['type' => $type, 'has_default' => $hasDefault]);
                    if ($fact !== null) {
                        $result[] = ['name' => $name, 'type' => $type, 'labels' => $labels, 'has_default' => $hasDefault, 'path' => $file->path, 'line' => $line, 'fact_id' => $fact->id];
                    }
                }
            }
        }
        usort($result, static fn (array $a, array $b): int => [$a['path'], $a['name']] <=> [$b['path'], $b['name']]);

        return $result;
    }

    private function isConfigurationPath(string $path): bool
    {
        return preg_match('~^(?:src/)?resources/config/config\.xml$~i', $path) === 1;
    }
}
