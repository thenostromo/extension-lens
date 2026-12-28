<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use DOMElement;
use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;

/** Reads supported Symfony DI XML only from validated container/services document structure. */
final class XmlServiceAnalyzer
{
    /**
     * @param list<IndexedFile> $files
     * @return array{services: list<array<string, mixed>>, configuration_files: list<array{path: string, type: string, status: string}>}
     */
    public function analyze(array $files, PlatformAnalysisContext $context): array
    {
        $services = [];
        $inventory = [];
        foreach ($files as $file) {
            $lower = strtolower($file->path);
            if ($file->type !== SourceFileType::Xml || (basename($lower) !== 'services.xml' && preg_match('~^(?:src/)?resources/config/config\.xml$~i', $file->path) !== 1)) {
                continue;
            }
            if (basename($lower) !== 'services.xml') {
                $inventory[] = ['path' => $file->path, 'type' => 'XML', 'status' => 'SUPPORTED_STATIC_SUBSET'];

                continue;
            }
            $inventory[] = ['path' => $file->path, 'type' => 'XML', 'status' => 'SUPPORTED_STATIC_SUBSET'];
            $document = ShopwareXml::load($file, $context);
            $root = $document?->documentElement;
            if (!$root instanceof DOMElement || $root->localName !== 'container' || !in_array($root->namespaceURI, [null, '', 'http://symfony.com/schema/dic/services'], true)) {
                if ($document !== null) {
                    $context->addServiceUnresolved('UNSUPPORTED_SERVICE_DOCUMENT_STRUCTURE', $file, max(1, $root?->getLineNo() ?? 1), 'Service XML must use a Symfony container root with a direct services element.');
                }

                continue;
            }
            $servicesNode = $this->childElement($root, 'services');
            if ($servicesNode === null) {
                $context->addServiceUnresolved('UNSUPPORTED_SERVICE_DOCUMENT_STRUCTURE', $file, max(1, $root->getLineNo()), 'Service XML container has no direct services element.');

                continue;
            }
            $defaults = $this->childElement($servicesNode, 'defaults');
            $servicesAutoconfigure = $this->readAutoconfigure($servicesNode, $file, $context);
            $servicesAutowire = $this->readBoolean($servicesNode, 'autowire', $file, $context);
            $defaultAutoconfigure = $defaults !== null && $defaults->hasAttribute('autoconfigure')
                ? $this->readAutoconfigure($defaults, $file, $context)
                : $servicesAutoconfigure;
            $defaultAutowire = $defaults !== null && $defaults->hasAttribute('autowire')
                ? $this->readBoolean($defaults, 'autowire', $file, $context)
                : $servicesAutowire;
            foreach ($servicesNode->childNodes as $serviceNode) {
                if (!$serviceNode instanceof DOMElement) {
                    continue;
                }
                if ($serviceNode->namespaceURI !== $root->namespaceURI) {
                    if (in_array($serviceNode->localName, ['service', 'alias'], true)) {
                        $context->addServiceUnresolved('FOREIGN_NAMESPACE_SERVICE_DECLARATION', $file, max(1, $serviceNode->getLineNo()), 'A service-like element in a foreign namespace is not treated as a Symfony DI declaration.');
                    }
                    continue;
                }
                if ($serviceNode->localName === 'alias') {
                    $this->appendAlias($serviceNode, $file, $context, $services);

                    continue;
                }
                if (in_array($serviceNode->localName, ['prototype', 'instanceof'], true)) {
                    $context->addServiceUnresolved('UNSUPPORTED_XML_SERVICE_DECLARATION', $file, max(1, $serviceNode->getLineNo()), 'Prototype and conditional service declarations are not expanded.');
                    continue;
                }
                if ($serviceNode->localName !== 'service') {
                    continue;
                }
                $id = trim($serviceNode->getAttribute('id'));
                $line = max(1, $serviceNode->getLineNo());
                if ($id === '') {
                    $context->addServiceUnresolved('SERVICE_WITHOUT_LITERAL_ID', $file, $line, 'Service has no explicit ID; generated identifiers are not inferred.');

                    continue;
                }
                if (!$context->reserveIntermediate($file, $line)) {
                    break;
                }
                $hasUnsupportedParent = $serviceNode->hasAttribute('parent');
                if ($hasUnsupportedParent || $serviceNode->hasAttribute('resource')) {
                    $context->addServiceUnresolved('UNSUPPORTED_XML_SERVICE_INHERITANCE', $file, $line, 'Parent definitions and resource expansion are not resolved.');
                }
                if (str_contains($id, '%') || str_contains($id, '$')) {
                    $context->addServiceUnresolved('DYNAMIC_SERVICE_ID', $file, $line, 'Service ID contains a parameter or dynamic expression.');

                    continue;
                }
                $alias = trim($serviceNode->getAttribute('alias'));
                if ($alias !== '') {
                    $this->appendAlias($serviceNode, $file, $context, $services, $id, $alias);

                    continue;
                }
                $class = trim($serviceNode->getAttribute('class'));
                if ($class === '' && $this->isFqcn($id)) {
                    $class = ltrim($id, '\\');
                }
                $factoryNode = $this->childElement($serviceNode, 'factory');
                $factory = '';
                if ($factoryNode !== null) {
                    $factoryClass = trim($factoryNode->getAttribute('class'));
                    $factoryService = trim($factoryNode->getAttribute('service'));
                    $factoryMethod = trim($factoryNode->getAttribute('method'));
                    if ((($factoryClass !== '') !== ($factoryService !== '')) && $factoryMethod !== ''
                        && !str_contains($factoryClass . $factoryService . $factoryMethod, '%')
                        && !str_contains($factoryClass . $factoryService . $factoryMethod, '$')) {
                        $factory = $factoryClass !== '' ? 'static:' . ltrim($factoryClass, '\\') . '::' . $factoryMethod : 'service:' . $factoryService . '::' . $factoryMethod;
                    } else {
                        $context->addServiceUnresolved('UNSUPPORTED_SERVICE_FACTORY', $file, max(1, $factoryNode->getLineNo()), 'Factory must use one literal class or service and a literal method.');
                    }
                } elseif ($serviceNode->hasAttribute('factory')) {
                    $factory = trim($serviceNode->getAttribute('factory'));
                    $context->addServiceUnresolved('UNSUPPORTED_SERVICE_FACTORY', $file, $line, 'The legacy factory attribute is opaque; structured factory declarations use Symfony child elements.');
                }
                $kind = ($factoryNode !== null || $factory !== '') ? 'FACTORY' : 'SERVICE';
                if ($factory !== '') {
                    $context->addServiceUnresolved('UNSUPPORTED_SERVICE_FACTORY', $file, $line, 'Factory declarations are recorded without inferring their runtime return type.');
                }
                if ($factoryNode !== null && $factory === '') {
                    continue;
                }
                if ($class !== '' && (str_contains($class, '%') || str_contains($class, '$'))) {
                    $context->addServiceUnresolved('DYNAMIC_SERVICE_CLASS', $file, $line, 'Service class contains a parameter or dynamic expression.');
                    $class = '';
                }
                $abstract = $serviceNode->hasAttribute('abstract') ? $this->literalBoolean($serviceNode->getAttribute('abstract')) : false;
                if ($abstract === null) {
                    $context->addServiceUnresolved('DYNAMIC_ABSTRACT_SERVICE', $file, $line, 'Abstract service setting is not a literal boolean.');
                }
                if ($class === '' && $factory === '') {
                    $context->addServiceUnresolved('SERVICE_WITHOUT_LITERAL_CLASS', $file, $line, 'Service has no literal class and its ID is not a fully qualified class name.');
                }
                $serviceAutoconfigure = $serviceNode->hasAttribute('autoconfigure')
                    ? $this->readAutoconfigure($serviceNode, $file, $context)
                    : $defaultAutoconfigure;
                $serviceAutowire = $serviceNode->hasAttribute('autowire')
                    ? $this->readBoolean($serviceNode, 'autowire', $file, $context)
                    : $defaultAutowire;
                $safeRegistration = $kind === 'SERVICE' && $abstract === false && !$hasUnsupportedParent && $class !== '';
                $arguments = [];
                $tags = [];
                $registrationFactIds = [];
                $registrationDeclarations = [];
                foreach ($serviceNode->childNodes as $child) {
                    if (!$child instanceof DOMElement) {
                        continue;
                    }
                    if ($child->namespaceURI !== $root->namespaceURI) {
                        if (in_array($child->localName, ['factory', 'argument', 'tag'], true)) {
                            $context->addServiceUnresolved('FOREIGN_NAMESPACE_SERVICE_DECLARATION', $file, max(1, $child->getLineNo()), 'A child declaration in a foreign namespace is not interpreted as Symfony DI.');
                        }
                        continue;
                    }
                    if ($child->localName === 'factory') {
                        continue;
                    }
                    if (!in_array($child->localName, ['argument', 'tag'], true)) {
                        $safeRegistration = false;
                        $context->addServiceUnresolved('UNSUPPORTED_XML_SERVICE_CONSTRUCTION', $file, max(1, $child->getLineNo()), 'Nested service construction declarations are recorded as unsupported.');
                        continue;
                    }
                    if ($child->localName === 'argument') {
                        if (!$context->reserveIntermediate($file, max(1, $child->getLineNo()))) {
                            break;
                        }
                        if ($child->childElementCount > 0) {
                            $context->addServiceUnresolved('UNSUPPORTED_XML_SERVICE_ARGUMENT', $file, max(1, $child->getLineNo()), 'Nested service argument structures are outside the supported XML subset.');

                            continue;
                        }
                        $argumentType = $child->getAttribute('type') ?: 'value';
                        $argumentValue = $argumentType === 'service' ? $child->getAttribute('id') : trim($child->textContent);
                        if ($argumentType === 'service' && ($argumentValue === '' || str_contains($argumentValue, '%') || str_contains($argumentValue, '$'))) {
                            $context->addServiceUnresolved('INVALID_XML_SERVICE_REFERENCE', $file, max(1, $child->getLineNo()), 'Service argument reference is missing or dynamic.');
                        }
                        $arguments[] = ['type' => $argumentType, 'value' => $argumentValue, 'key' => $child->getAttribute('key') ?: null];
                    } elseif ($child->localName === 'tag') {
                        if (!$context->reserveIntermediate($file, max(1, $child->getLineNo()))) {
                            break;
                        }
                        $tagName = trim($child->getAttribute('name'));
                        if ($tagName === '') {
                            $context->addServiceUnresolved('SERVICE_TAG_WITHOUT_NAME', $file, max(1, $child->getLineNo()), 'Service tag has no literal name.');
                            continue;
                        }
                        $attributes = [];
                        foreach ($child->attributes as $attribute) {
                            if ($attribute->name !== 'name') {
                                $attributes[$attribute->name] = $attribute->value;
                            }
                        }
                        $tagFact = $context->addFact('SERVICE_TAG_DECLARATION', $tagName, $file, max(1, $child->getLineNo()), details: ['service_id' => $id, 'attributes' => $attributes]);
                        if ($tagFact === null) {
                            continue;
                        }
                        if ($tagName === 'kernel.event_subscriber' && $safeRegistration) {
                            $registrationFactIds[] = $tagFact->id;
                            $registrationDeclarations[] = ['kind' => 'EXPLICIT_SERVICE_TAG', 'path' => $file->path, 'line' => max(1, $child->getLineNo()), 'fact_id' => $tagFact->id];
                        }
                        $tags[] = ['name' => $tagName, 'attributes' => $attributes, 'fact_id' => $tagFact->id, 'path' => $file->path, 'line' => max(1, $child->getLineNo())];
                    }
                }
                $priorityText = trim($serviceNode->getAttribute('decoration-priority'));
                $priority = $priorityText !== '' && preg_match('/^-?[0-9]+$/', $priorityText) === 1 ? (int) $priorityText : null;
                if ($priorityText !== '' && $priority === null) {
                    $context->addServiceUnresolved('DYNAMIC_DECORATION_PRIORITY', $file, $line, 'Decoration priority is not a valid integer literal.');
                }
                $endLine = $line;
                foreach ($serviceNode->childNodes as $serviceChild) {
                    if ($serviceChild instanceof DOMElement) {
                        $endLine = max($endLine, $serviceChild->getLineNo());
                    }
                }
                $serviceFact = $context->addFact('SERVICE_DECLARATION', $id, $file, $line, $endLine, ['service_kind' => $kind, 'class' => $class ?: null, 'abstract' => $abstract]);
                if ($serviceFact === null) {
                    continue;
                }
                if ($serviceAutoconfigure === true && $safeRegistration) {
                    $autoconfigureNode = $this->literalBoolean($serviceNode->getAttribute('autoconfigure')) === true
                        ? $serviceNode
                        : ($defaults !== null && $this->literalBoolean($defaults->getAttribute('autoconfigure')) === true ? $defaults : $servicesNode);
                    $autoFact = $context->addFact('SERVICE_AUTOCONFIGURATION', $id, $file, max(1, $autoconfigureNode->getLineNo()), details: ['enabled' => true]);
                    if ($autoFact !== null) {
                        $registrationFactIds[] = $autoFact->id;
                        $registrationDeclarations[] = ['kind' => 'AUTOCONFIGURATION', 'path' => $file->path, 'line' => max(1, $autoconfigureNode->getLineNo()), 'fact_id' => $autoFact->id];
                    }
                }
                $services[] = ['id' => $id, 'kind' => $kind, 'class' => $class ?: null, 'alias_target' => null, 'factory' => $factory ?: null, 'abstract' => $abstract, 'autowire' => $serviceAutowire, 'autoconfigure' => $serviceAutoconfigure, 'arguments' => $arguments, 'tags' => $tags, 'decorates' => $serviceNode->getAttribute('decorates') ?: null, 'decoration_priority' => $priority, 'path' => $file->path, 'line' => $line, 'fact_id' => $serviceFact->id, 'registration_fact_ids' => $registrationFactIds, 'registration_declarations' => $registrationDeclarations];
            }
        }
        usort($services, static fn (array $a, array $b): int => [$a['path'], $a['id']] <=> [$b['path'], $b['id']]);
        usort($inventory, static fn (array $a, array $b): int => [$a['path'], $a['type']] <=> [$b['path'], $b['type']]);

        return ['services' => $services, 'configuration_files' => $inventory];
    }

    /** @param list<array<string, mixed>> $services */
    private function appendAlias(DOMElement $node, IndexedFile $file, PlatformAnalysisContext $context, array &$services, ?string $id = null, ?string $target = null): void
    {
        $id ??= trim($node->getAttribute('id'));
        $target ??= trim($node->getAttribute('alias')) ?: trim($node->getAttribute('target'));
        $line = max(1, $node->getLineNo());
        if ($id === '' || $target === '') {
            $context->addServiceUnresolved('DYNAMIC_SERVICE_ALIAS', $file, $line, 'Service alias requires literal ID and target attributes.');

            return;
        }
        if (!$context->reserveIntermediate($file, $line)) {
            return;
        }
        if (str_contains($id, '%') || str_contains($id, '$') || str_contains($target, '%') || str_contains($target, '$')) {
            $context->addServiceUnresolved('DYNAMIC_SERVICE_ALIAS', $file, $line, 'Service alias contains a parameter or dynamic expression.');

            return;
        }
        $fact = $context->addFact('SERVICE_ALIAS_DECLARATION', $id, $file, $line, details: ['target' => $target]);
        if ($fact === null) {
            return;
        }
        $services[] = ['id' => $id, 'kind' => 'ALIAS', 'class' => null, 'alias_target' => $target, 'factory' => null, 'abstract' => null, 'autowire' => null, 'autoconfigure' => null, 'arguments' => [], 'tags' => [], 'decorates' => null, 'decoration_priority' => null, 'path' => $file->path, 'line' => $line, 'fact_id' => $fact->id, 'registration_fact_ids' => [], 'registration_declarations' => []];
    }

    private function literalBoolean(string $value): ?bool
    {
        return match (strtolower(trim($value))) {
            'true', '1' => true,
            'false', '0' => false,
            default => null,
        };
    }

    private function readAutoconfigure(DOMElement $node, IndexedFile $file, PlatformAnalysisContext $context): ?bool
    {
        if (!$node->hasAttribute('autoconfigure')) {
            return null;
        }
        $value = $this->literalBoolean($node->getAttribute('autoconfigure'));
        if ($value === null) {
            $context->addServiceUnresolved('DYNAMIC_SERVICE_AUTOCONFIGURE', $file, max(1, $node->getLineNo()), 'Autoconfiguration is not a literal boolean.');
        }

        return $value;
    }

    private function readBoolean(DOMElement $node, string $attribute, IndexedFile $file, PlatformAnalysisContext $context): ?bool
    {
        if (!$node->hasAttribute($attribute)) {
            return null;
        }
        $value = $this->literalBoolean($node->getAttribute($attribute));
        if ($value === null) {
            $context->addServiceUnresolved('DYNAMIC_SERVICE_' . strtoupper($attribute), $file, max(1, $node->getLineNo()), $attribute . ' is not a literal boolean.');
        }
        return $value;
    }

    private function isFqcn(string $id): bool
    {
        return preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)+$/', $id) === 1;
    }

    private function childElement(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName && $child->namespaceURI === $parent->namespaceURI) {
                return $child;
            }
        }

        return null;
    }
}
