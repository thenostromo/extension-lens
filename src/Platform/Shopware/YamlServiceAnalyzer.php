<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use Symfony\Component\Yaml\Yaml;

/** Reads a deliberately small, non-executing subset of Symfony YAML service configuration. */
final class YamlServiceAnalyzer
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
            if ($file->type !== SourceFileType::Yaml || preg_match('~(^|/)services\.ya?ml$~i', $file->path) !== 1) {
                continue;
            }
            $inventory[] = ['path' => $file->path, 'type' => 'YAML', 'status' => 'SUPPORTED_STATIC_SUBSET'];
            $bytes = $file->sourceBytes();
            if (preg_match('/(^|\s)[&*][A-Za-z0-9_-]+\b/m', $bytes) === 1 || str_contains($bytes, '!')) {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_FEATURE', $file, 1, 'YAML anchors, aliases and tagged values are outside the supported static subset.');
                $this->setInventoryStatus($inventory, count($inventory) - 1, $file->path, 'UNSUPPORTED_DECLARATIONS');
                continue;
            }
            try {
                $document = Yaml::parse($bytes, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE | Yaml::PARSE_EXCEPTION_ON_ALIAS, 32, 0);
            } catch (\Throwable) {
                $context->addServiceUnresolved('MALFORMED_YAML_SERVICE_CONFIGURATION', $file, 1, 'Service YAML could not be parsed safely.');
                $this->setInventoryStatus($inventory, count($inventory) - 1, $file->path, 'MALFORMED_OR_REJECTED');
                continue;
            }
            if (!is_array($document) || !isset($document['services']) || !is_array($document['services'])) {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_STRUCTURE', $file, 1, 'Service YAML must contain a services mapping.');
                $this->setInventoryStatus($inventory, count($inventory) - 1, $file->path, 'UNSUPPORTED_DECLARATIONS');
                continue;
            }
            if (isset($document['imports'])) {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_IMPORT', $file, 1, 'Imported service configuration is not followed.');
            }
            $definitions = $document['services'];
            $defaults = is_array($definitions['_defaults'] ?? null) ? $definitions['_defaults'] : [];
            foreach (array_diff(array_keys($defaults), ['autowire', 'autoconfigure', 'tags']) as $defaultName) {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_DEFAULT', $file, 1, 'The _defaults setting ' . $defaultName . ' is outside the supported subset.');
            }
            if (isset($definitions['_instanceof'])) {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_INSTANCEOF_DEFAULTS', $file, 1, 'Conditional _instanceof service defaults are not expanded.');
            }
            $defaultTags = $this->tags($defaults['tags'] ?? [], $file, $context, '');
            foreach ($definitions as $id => $definition) {
                if ($id === '_defaults' || $id === '_instanceof') {
                    continue;
                }
                if (!is_string($id) || trim($id) === '') {
                    $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_ID', $file, 1, 'YAML service IDs must be literal strings.');
                    continue;
                }
                if (!$context->reserveIntermediate($file, 1)) {
                    break;
                }
                if (is_string($definition) && str_starts_with($definition, '@') && !str_starts_with($definition, '@=')) {
                    $target = ltrim(substr($definition, 1), '?');
                    $this->appendAlias($id, $target, $file, $context, $services);
                    continue;
                }
                if ($definition === null) {
                    $definition = [];
                }
                if (!is_array($definition)) {
                    $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_DEFINITION', $file, 1, 'Service declaration must be a mapping or a literal service alias.');
                    continue;
                }
                $supportedKeys = ['class', 'alias', 'arguments', 'autowire', 'autoconfigure', 'tags', 'decorates', 'decoration_priority', 'abstract', 'factory', 'resource', 'exclude', 'load', 'parent', 'configurator'];
                $unknownKeys = array_diff(array_keys($definition), $supportedKeys);
                foreach ($unknownKeys as $unknownKey) {
                    $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_SETTING', $file, 1, 'Service setting ' . (is_string($unknownKey) ? $unknownKey : 'with a dynamic key') . ' is outside the supported subset.');
                }
                foreach (['resource', 'exclude', 'load', 'parent', 'configurator', 'factory'] as $unsupported) {
                    if (array_key_exists($unsupported, $definition)) {
                        $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_CONSTRUCTION', $file, 1, 'Resource expansion, inheritance, factories and configurators are not resolved from YAML.');
                    }
                }
                $hasFactory = array_key_exists('factory', $definition);
                $abstract = false;
                if (array_key_exists('abstract', $definition)) {
                    if (is_bool($definition['abstract'])) {
                        $abstract = $definition['abstract'];
                    } else {
                        $context->addServiceUnresolved('DYNAMIC_YAML_ABSTRACT_SERVICE', $file, 1, 'Abstract service setting must be a literal boolean.');
                        $abstract = null;
                    }
                }
                $classProvided = array_key_exists('class', $definition);
                $class = $classProvided ? $definition['class'] : ($this->isFqcn($id) ? ltrim($id, '\\') : null);
                if ($classProvided && (!is_string($class) || !$this->literal($class))) {
                    $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_CLASS', $file, 1, 'Service class must be a literal class name.');
                    $class = null;
                }
                $aliasProvided = array_key_exists('alias', $definition);
                $alias = $definition['alias'] ?? null;
                if (is_string($alias) && $alias !== '') {
                    $this->appendAlias($id, $alias, $file, $context, $services);
                    continue;
                }
                if ($aliasProvided) {
                    $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_ALIAS', $file, 1, 'Alias target must be a literal service ID.');
                }
                $arguments = $this->arguments($definition['arguments'] ?? [], $file, $context);
                $autowireProvided = array_key_exists('autowire', $definition) || array_key_exists('autowire', $defaults);
                $autoconfigureProvided = array_key_exists('autoconfigure', $definition) || array_key_exists('autoconfigure', $defaults);
                $autowireRaw = array_key_exists('autowire', $definition) ? $definition['autowire'] : ($defaults['autowire'] ?? null);
                $autoconfigureRaw = array_key_exists('autoconfigure', $definition) ? $definition['autoconfigure'] : ($defaults['autoconfigure'] ?? null);
                $autowire = $this->boolean($autowireRaw, $autowireProvided, $file, $context, 'autowire');
                $autoconfigure = $this->boolean($autoconfigureRaw, $autoconfigureProvided, $file, $context, 'autoconfigure');
                $tags = [...$defaultTags, ...$this->tags($definition['tags'] ?? [], $file, $context, $id)];
                $decorates = $definition['decorates'] ?? null;
                if ($decorates !== null && (!is_string($decorates) || !$this->literal($decorates))) {
                    $context->addServiceUnresolved('DYNAMIC_YAML_DECORATION', $file, 1, 'Decorated service ID must be a literal string.');
                    $decorates = null;
                }
                $priority = $definition['decoration_priority'] ?? null;
                if ($priority !== null && !is_int($priority)) {
                    $context->addServiceUnresolved('DYNAMIC_YAML_DECORATION_PRIORITY', $file, 1, 'Decoration priority must be an integer literal.');
                    $priority = null;
                }
                $kind = $hasFactory ? 'FACTORY' : 'SERVICE';
                $safeRegistration = !$hasFactory && $abstract === false && $class !== null && !$aliasProvided && $unknownKeys === [];
                foreach (['resource', 'parent', 'configurator'] as $unsafeKey) {
                    $safeRegistration = $safeRegistration && !array_key_exists($unsafeKey, $definition);
                }
                $fact = $context->addFact('SERVICE_DECLARATION', $id, $file, 1, max(1, $file->lineCount), ['service_kind' => $kind, 'class' => $class, 'abstract' => $abstract]);
                if ($fact === null) {
                    continue;
                }
                $registrationFactIds = [];
                $registrationDeclarations = [];
                foreach ($tags as $tag) {
                    if (!$safeRegistration) {
                        continue;
                    }
                    if ($tag['name'] === 'kernel.event_subscriber') {
                        $registrationFactIds[] = $tag['fact_id'];
                        $registrationDeclarations[] = ['kind' => 'EXPLICIT_SERVICE_TAG', 'path' => $tag['path'], 'line' => $tag['line'], 'fact_id' => $tag['fact_id']];
                    }
                }
                if ($autoconfigure === true && $safeRegistration) {
                    $autoFact = $context->addFact('SERVICE_AUTOCONFIGURATION', $id, $file, 1, max(1, $file->lineCount), ['enabled' => true]);
                    if ($autoFact !== null) {
                        $registrationFactIds[] = $autoFact->id;
                        $registrationDeclarations[] = ['kind' => 'AUTOCONFIGURATION', 'path' => $file->path, 'line' => null, 'fact_id' => $autoFact->id];
                    }
                }
                $services[] = ['id' => $id, 'kind' => $kind, 'class' => $class, 'alias_target' => null, 'factory' => null, 'abstract' => $abstract, 'autoconfigure' => $autoconfigure, 'arguments' => $arguments, 'tags' => $tags, 'decorates' => $decorates, 'decoration_priority' => $priority, 'path' => $file->path, 'line' => null, 'fact_id' => $fact->id, 'registration_fact_ids' => $registrationFactIds, 'registration_declarations' => $registrationDeclarations, 'source_format' => 'YAML', 'declaration_origin' => 'services mapping', 'autowire' => $autowire];
            }
        }

        return ['services' => $services, 'configuration_files' => $inventory];
    }

    /** @param list<array<string, mixed>> $services */
    private function appendAlias(string $id, string $target, IndexedFile $file, PlatformAnalysisContext $context, array &$services): void
    {
        if (!$this->literal($id) || !$this->literal($target)) {
            $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_ALIAS', $file, 1, 'Alias IDs and targets must be literal strings.');
            return;
        }
        if (!$context->reserveIntermediate($file, 1)) {
            return;
        }
        $fact = $context->addFact('SERVICE_ALIAS_DECLARATION', $id, $file, 1, max(1, $file->lineCount), ['target' => $target]);
        if ($fact !== null) {
            $services[] = ['id' => $id, 'kind' => 'ALIAS', 'class' => null, 'alias_target' => $target, 'factory' => null, 'abstract' => null, 'autoconfigure' => null, 'autowire' => null, 'arguments' => [], 'tags' => [], 'decorates' => null, 'decoration_priority' => null, 'path' => $file->path, 'line' => null, 'fact_id' => $fact->id, 'registration_fact_ids' => [], 'registration_declarations' => [], 'source_format' => 'YAML', 'declaration_origin' => 'services mapping'];
        }
    }

    /** @return list<array{type: string, value: string|int|float|bool|null, key: ?string}> */
    private function arguments(mixed $value, IndexedFile $file, PlatformAnalysisContext $context): array
    {
        if ($value === [] || $value === null) {
            return [];
        }
        if (!is_array($value)) {
            $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_ARGUMENTS', $file, 1, 'Service arguments must be a simple mapping or sequence.');
            return [];
        }
        $arguments = [];
        foreach ($value as $key => $argument) {
            if (!$context->reserveIntermediate($file, 1)) {
                break;
            }
            $type = 'value';
            if (is_string($argument) && str_starts_with($argument, '@') && !str_starts_with($argument, '@@')) {
                if (str_starts_with($argument, '@=')) {
                    $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_ARGUMENT', $file, 1, 'Expression service arguments are not evaluated.');
                    continue;
                }
                $type = 'service';
                $argument = ltrim(substr($argument, 1), '?');
            } elseif (is_array($argument) || is_object($argument)) {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_ARGUMENT', $file, 1, 'Nested or tagged service arguments are not expanded.');
                continue;
            } elseif (is_string($argument) && str_contains($argument, '%')) {
                $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_ARGUMENT', $file, 1, 'Parameterized service arguments are not resolved.');
                continue;
            }
            if (is_float($argument) && !is_finite($argument)) {
                $context->addServiceUnresolved('INVALID_YAML_SERVICE_ARGUMENT', $file, 1, 'Non-finite numeric service arguments are rejected.');
                continue;
            }
            if (!is_string($argument) && !is_int($argument) && !is_float($argument) && !is_bool($argument) && $argument !== null) {
                continue;
            }
            $arguments[] = ['type' => $type, 'value' => $argument, 'key' => is_string($key) ? $key : null];
        }
        return $arguments;
    }

    /** @return list<array{name: string, attributes: array<string, string|int|float|bool|null>, fact_id: string, path: string, line: null}> */
    private function tags(mixed $value, IndexedFile $file, PlatformAnalysisContext $context, string $serviceId): array
    {
        if ($value === [] || $value === null) {
            return [];
        }
        if (!is_array($value)) {
            $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_TAG', $file, 1, 'Tags must be a sequence of literal names or mappings.');
            return [];
        }
        $tags = [];
        foreach ($value as $tag) {
            if (!$context->reserveIntermediate($file, 1)) {
                break;
            }
            $attributes = [];
            if (is_string($tag)) {
                $name = $tag;
            } elseif (is_array($tag) && is_string($tag['name'] ?? null)) {
                $name = $tag['name'];
                foreach ($tag as $key => $attribute) {
                    if ($key === 'name') {
                        continue;
                    }
                    if (is_float($attribute) && !is_finite($attribute)) {
                        $context->addServiceUnresolved('INVALID_YAML_SERVICE_TAG', $file, 1, 'Non-finite numeric tag attributes are rejected.');
                    } elseif (is_string($key) && (is_string($attribute) || is_int($attribute) || is_float($attribute) || is_bool($attribute) || $attribute === null)) {
                        $attributes[$key] = $attribute;
                    } else {
                        $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_TAG', $file, 1, 'Tag attributes must be scalar literals.');
                    }
                }
            } else {
                $context->addServiceUnresolved('UNSUPPORTED_YAML_SERVICE_TAG', $file, 1, 'Tag entry has no literal name.');
                continue;
            }
            if (!$this->literal($name)) {
                $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_TAG', $file, 1, 'Tag name must be literal.');
                continue;
            }
            $fact = $context->addFact('SERVICE_TAG_DECLARATION', $name, $file, 1, max(1, $file->lineCount), ['service_id' => $serviceId, 'attributes' => $attributes]);
            if ($fact !== null) {
                $tags[] = ['name' => $name, 'attributes' => $attributes, 'fact_id' => $fact->id, 'path' => $file->path, 'line' => null];
            }
        }
        return $tags;
    }

    private function boolean(mixed $value, bool $provided, IndexedFile $file, PlatformAnalysisContext $context, string $name): ?bool
    {
        if ($value === null) {
            if ($provided) {
                $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_OPTION', $file, 1, 'Service ' . $name . ' must be a boolean literal.');
            }
            return null;
        }
        if (!is_bool($value)) {
            $context->addServiceUnresolved('DYNAMIC_YAML_SERVICE_OPTION', $file, 1, 'Service ' . $name . ' must be a boolean literal.');
            return null;
        }
        return $value;
    }

    private function literal(string $value): bool
    {
        return trim($value) !== '' && !str_contains($value, '%') && !str_contains($value, '$');
    }

    private function isFqcn(string $id): bool
    {
        return preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)+$/', $id) === 1;
    }

    /** @param list<array{path: string, type: string, status: string}> $inventory */
    private function setInventoryStatus(array &$inventory, int $index, string $path, string $status): void
    {
        $inventory[$index] = ['path' => $path, 'type' => 'YAML', 'status' => $status];
    }
}
