<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use DOMDocument;
use DOMElement;
use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\EvidenceFactory;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Throwable;

/**
 * Performs Shopware-oriented interpretation over scanner-owned byte snapshots and PHP ASTs.
 *
 * This adapter never loads Shopware classes, executes extension PHP, builds a Symfony container,
 * or resolves external XML resources. A declaration is evidence of source configuration only.
 */
final class ShopwareAnalyzer
{
    private const string PLUGIN_BASE = 'Shopware\\Core\\Framework\\Plugin';
    private const string SUBSCRIBER_INTERFACE = 'Shopware\\Core\\Framework\\Event\\EventSubscriberInterface';

    /** @var list<Fact> */
    private array $facts = [];

    /** @var list<Evidence> */
    private array $evidence = [];

    /** @var list<UnresolvedReference> */
    private array $unresolved = [];

    private EvidenceFactory $evidenceFactory;

    /** @var array<string, string> */
    private array $metadataFactIds = [];

    /** @var array<string, string> */
    private array $indicatorFactIds = [];

    /** @var array<string, list<Stmt>|null> */
    private array $resolvedPhpAsts = [];

    public function __construct(private readonly EvidenceValidator $evidenceValidator = new EvidenceValidator())
    {
    }

    public function analyze(SourceAnalysisResult $source, PlatformSelection $selection): PlatformAnalysisResult
    {
        $this->facts = [];
        $this->evidence = [];
        $this->unresolved = [];
        $this->evidenceFactory = new EvidenceFactory();
        $this->metadataFactIds = [];
        $this->indicatorFactIds = [];
        $this->resolvedPhpAsts = [];
        if ($selection === PlatformSelection::None) {
            return new PlatformAnalysisResult($selection, ['status' => 'NOT_REQUESTED', 'indicators' => [], 'missing' => [], 'fact_ids' => []], ['package_name' => null, 'declared_version' => null, 'plugin_class' => null, 'compatibility' => [], 'dependencies' => [], 'labels' => [], 'fact_ids' => []], [], [], [], [], [], [], [], []);
        }
        $index = $source->ast->sourceIndex;
        $composer = null;
        foreach ($index->files as $file) {
            if ($file->path === 'composer.json') {
                $composer = $file;

                break;
            }
        }

        $metadata = $this->readComposerMetadata($composer);
        $phpClasses = $this->readPhpClasses($index->files);
        $typeDeclared = $metadata['type'] === 'shopware-platform-plugin';
        $pluginDeclared = is_string($metadata['plugin_class']) && trim($metadata['plugin_class']) !== '';
        $coreRequired = isset($metadata['dependencies']['shopware/core']);
        $composerUnreadable = false;
        foreach ($this->unresolved as $reference) {
            if ($reference->path === 'composer.json' && str_starts_with($reference->kind, 'INVALID_COMPOSER_JSON')) {
                $composerUnreadable = true;
                break;
            }
        }
        $pluginExtends = false;
        $declaredClassExtends = false;
        foreach ($phpClasses as $class) {
            if (in_array(self::PLUGIN_BASE, $class['extends'], true)) {
                $pluginExtends = true;
                if ($metadata['plugin_class'] !== null && strcasecmp(ltrim($metadata['plugin_class'], '\\'), ltrim($class['class'], '\\')) === 0) {
                    $declaredClassExtends = true;
                }
            }
        }
        $indicators = [];
        if ($typeDeclared) {
            $indicators[] = 'COMPOSER_PLUGIN_TYPE';
        }
        if ($pluginDeclared) {
            $indicators[] = 'COMPOSER_PLUGIN_CLASS';
        }
        if ($coreRequired) {
            $indicators[] = 'SHOPWARE_CORE_DEPENDENCY';
        }
        if ($pluginExtends) {
            $indicators[] = 'SHOPWARE_PLUGIN_INHERITANCE';
        }
        $detectionStatus = $typeDeclared && $pluginDeclared && $declaredClassExtends
            ? 'CONFIRMED'
            : ($indicators === [] && !$composerUnreadable ? 'ABSENT' : 'INCOMPLETE');
        $missing = [];
        foreach ([['COMPOSER_PLUGIN_TYPE', $typeDeclared], ['COMPOSER_PLUGIN_CLASS', $pluginDeclared], ['DECLARED_PLUGIN_CLASS_INHERITS_SHOPWARE_PLUGIN', $declaredClassExtends]] as [$name, $present]) {
            if (!$present) {
                $missing[] = $name;
            }
        }
        if ($composerUnreadable) {
            $missing[] = 'COMPOSER_MANIFEST_UNREADABLE';
        }

        $this->addJsonFacts($composer, $metadata);
        $this->addDetectionFacts($composer, $phpClasses, $indicators);
        $shouldAnalyzeShopware = $selection === PlatformSelection::Shopware || $indicators !== [] || $composerUnreadable;
        [$services, $configurationFiles] = $shouldAnalyzeShopware ? $this->readServices($index->files, $selection) : [[], []];
        $configuration = $shouldAnalyzeShopware ? $this->readConfiguration($index->files, $selection) : [];
        $subscribers = $shouldAnalyzeShopware ? $this->readSubscribers($index->files, $services) : [];
        $systemConfigAccesses = $shouldAnalyzeShopware ? $this->readSystemConfigAccesses($index->files) : [];
        foreach ($configurationFiles as &$configurationFile) {
            foreach ($this->unresolved as $reference) {
                if ($reference->path === $configurationFile['path'] && in_array($reference->kind, ['MALFORMED_XML', 'XML_DTD_OR_ENTITY_REJECTED'], true)) {
                    $configurationFile['status'] = 'MALFORMED_OR_REJECTED';
                }
            }
        }
        unset($configurationFile);

        $this->sortOutput();
        $this->evidenceValidator->validate($index, $this->evidence, $this->facts, $this->unresolved);

        return new PlatformAnalysisResult(
            $selection,
            ['status' => $detectionStatus, 'indicators' => $indicators, 'missing' => $missing, 'fact_ids' => $this->indicatorFactIds],
            [
                'package_name' => $metadata['name'],
                'declared_version' => $metadata['version'],
                'plugin_class' => $metadata['plugin_class'],
                'compatibility' => $metadata['compatibility'],
                'dependencies' => $metadata['dependencies'],
                'labels' => $metadata['labels'],
                'fact_ids' => $this->metadataFactIds,
            ],
            $services,
            $subscribers,
            $configuration,
            $systemConfigAccesses,
            $configurationFiles,
            $this->facts,
            $this->evidence,
            $this->unresolved,
        );
    }

    /** @return array{name: ?string, version: ?string, type: ?string, plugin_class: ?string, compatibility: array<string, string>, dependencies: array<string, string>, labels: array<string, string>, decoded: array<string, mixed>} */
    private function readComposerMetadata(?IndexedFile $file): array
    {
        $empty = ['name' => null, 'version' => null, 'type' => null, 'plugin_class' => null, 'compatibility' => [], 'dependencies' => [], 'labels' => [], 'decoded' => []];
        if ($file === null) {
            return $empty;
        }
        try {
            $rootValue = json_decode($file->sourceBytes(), false, 512, JSON_THROW_ON_ERROR);
            if (!$rootValue instanceof \stdClass) {
                $this->addUnresolved('INVALID_COMPOSER_JSON_SHAPE', $file, 1, 'composer.json root must be a JSON object.');
                return $empty;
            }
            $decoded = json_decode($file->sourceBytes(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->addUnresolved('INVALID_COMPOSER_JSON', $file, 1, 'composer.json could not be decoded as JSON.');
            return $empty;
        }
        $extra = is_array($decoded['extra'] ?? null) ? $decoded['extra'] : [];
        $require = is_array($decoded['require'] ?? null) ? $decoded['require'] : [];
        $compatibility = [];
        if (isset($require['shopware/core']) && is_string($require['shopware/core'])) {
            $compatibility['shopware/core'] = $require['shopware/core'];
        }
        $labels = [];
        $rawLabels = $extra['label'] ?? $extra['labels'] ?? [];
        if (is_array($rawLabels)) {
            foreach ($rawLabels as $locale => $label) {
                if (is_string($locale) && is_string($label)) {
                    $labels[$locale] = $label;
                }
            }
        }
        return [
            'name' => is_string($decoded['name'] ?? null) ? $decoded['name'] : null,
            'version' => is_string($decoded['version'] ?? null) ? $decoded['version'] : null,
            'type' => is_string($decoded['type'] ?? null) ? $decoded['type'] : null,
            'plugin_class' => is_string($extra['shopware-plugin-class'] ?? null) ? $extra['shopware-plugin-class'] : null,
            'compatibility' => $compatibility,
            'dependencies' => array_filter($require, 'is_string'),
            'labels' => $labels,
            'decoded' => $decoded,
        ];
    }

    /** @param list<IndexedFile> $files
     *  @return list<array{class: string, extends: list<string>, file: IndexedFile, node: Stmt\Class_}>
     */
    private function readPhpClasses(array $files): array
    {
        $classes = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Php) {
                continue;
            }
            $nodes = $this->resolvedPhpAst($file);
            if ($nodes === null) {
                continue;
            }
            $walk = function (array $nodes) use (&$walk, &$classes, $file): void {
                foreach ($nodes as $node) {
                    if ($node instanceof Stmt\Class_ && $node->name !== null) {
                        $resolved = $node->namespacedName ?? $node->name;
                        $extends = $node->extends?->getAttribute('resolvedName');
                        $classes[] = ['class' => $resolved->toString(), 'extends' => $extends instanceof Name ? [$extends->toString()] : [], 'file' => $file, 'node' => $node];
                    }
                    if ($node instanceof Stmt\Namespace_ || $node instanceof Stmt\ClassLike) {
                        $walk($node->stmts ?? []);
                    }
                }
            };
            $walk($nodes);
        }
        return $classes;
    }

    /** @param array<string, mixed> $metadata */
    private function addJsonFacts(?IndexedFile $file, array $metadata): void
    {
        if ($file === null) {
            return;
        }
        foreach (['name' => 'COMPOSER_PACKAGE_NAME', 'version' => 'DECLARED_VERSION', 'type' => 'COMPOSER_PACKAGE_TYPE'] as $key => $kind) {
            if (is_string($metadata[$key] ?? null) && trim($metadata[$key]) !== '') {
                $this->metadataFactIds[$key] = $this->addFact($kind, $metadata[$key], $file, $this->jsonKeyLine($file->sourceBytes(), $key))->id;
            }
        }
        if (is_string($metadata['plugin_class'] ?? null) && trim($metadata['plugin_class']) !== '') {
            $this->metadataFactIds['plugin_class'] = $this->addFact('SHOPWARE_PLUGIN_CLASS_DECLARATION', $metadata['plugin_class'], $file, $this->jsonKeyLine($file->sourceBytes(), 'shopware-plugin-class'))->id;
        }
        foreach ($metadata['dependencies'] as $package => $constraint) {
            if (is_string($package) && is_string($constraint)) {
                $this->metadataFactIds['dependency:' . $package] = $this->addFact('COMPOSER_DEPENDENCY', $package . ' ' . $constraint, $file, $this->jsonKeyLine($file->sourceBytes(), $package))->id;
            }
        }
        foreach ($metadata['labels'] as $locale => $label) {
            $this->metadataFactIds['label:' . $locale] = $this->addFact('PLUGIN_LABEL', 'label:' . $locale, $file, $this->jsonKeyLine($file->sourceBytes(), $locale), details: ['value' => $label])->id;
        }
    }

    /** @param list<array{class: string, extends: list<string>, file: IndexedFile, node: Stmt\Class_}> $classes
     *  @param list<string> $indicators
     */
    private function addDetectionFacts(?IndexedFile $composer, array $classes, array $indicators): void
    {
        if ($composer !== null) {
            foreach (['shopware-platform-plugin' => 'COMPOSER_PLUGIN_TYPE', 'shopware-plugin-class' => 'COMPOSER_PLUGIN_CLASS', 'shopware/core' => 'SHOPWARE_CORE_DEPENDENCY'] as $needle => $kind) {
                if (in_array($kind, $indicators, true)) {
                    $this->indicatorFactIds[$kind] = $this->addFact('PLATFORM_INDICATOR', $kind, $composer, $this->jsonKeyLine($composer->sourceBytes(), $needle))->id;
                }
            }
        }
        foreach ($classes as $class) {
            if (in_array(self::PLUGIN_BASE, $class['extends'], true)) {
                $this->indicatorFactIds['SHOPWARE_PLUGIN_INHERITANCE'] = $this->addFact('PLATFORM_INDICATOR', 'SHOPWARE_PLUGIN_INHERITANCE', $class['file'], $class['node']->getStartLine(), $class['node']->getEndLine(), ['class' => $class['class'], 'base_class' => self::PLUGIN_BASE])->id;
            }
        }
    }

    /** @param list<IndexedFile> $files
     *  @return array{list<array<string, mixed>>, list<array{path: string, type: string, status: string}>}
     */
    private function readServices(array $files, PlatformSelection $selection): array
    {
        $services = [];
        $inventory = [];
        foreach ($files as $file) {
            $lower = strtolower($file->path);
            if ($file->type === SourceFileType::Php && basename($lower) === 'services.php') {
                $inventory[] = ['path' => $file->path, 'type' => 'PHP', 'status' => 'UNSUPPORTED_STATIC_CONSTRUCTION'];
                continue;
            }
            if ($file->type === SourceFileType::Yaml && preg_match('~(^|/)services\.ya?ml$~i', $file->path) === 1) {
                $inventory[] = ['path' => $file->path, 'type' => 'YAML', 'status' => 'UNSUPPORTED_DECLARATIONS'];
                continue;
            }
            if ($file->type === SourceFileType::Xml && strtolower($file->path) === 'resources/config/config.xml' && $selection !== PlatformSelection::None) {
                $inventory[] = ['path' => $file->path, 'type' => 'XML', 'status' => 'SUPPORTED_STATIC_SUBSET'];
                continue;
            }
            if ($file->type !== SourceFileType::Xml || basename($lower) !== 'services.xml' || $selection === PlatformSelection::None) {
                continue;
            }
            $inventory[] = ['path' => $file->path, 'type' => 'XML', 'status' => 'SUPPORTED_STATIC_SUBSET'];
            $document = $this->loadXml($file);
            if ($document === null) {
                continue;
            }
            foreach ($document->getElementsByTagName('service') as $serviceNode) {
                $id = $serviceNode->getAttribute('id');
                $class = $serviceNode->getAttribute('class');
                $line = max(1, $serviceNode->getLineNo());
                if ($id === '') {
                    $this->addUnresolved('SERVICE_WITHOUT_LITERAL_ID', $file, $line, 'Service has no explicit ID; ExtensionLens does not infer a generated identifier.');
                    continue;
                }
                if ($class === '') {
                    $this->addUnresolved('SERVICE_WITHOUT_LITERAL_CLASS', $file, $line, 'Service has no literal class; factory or generated class resolution is not attempted.');
                }
                $priorityText = $serviceNode->getAttribute('decoration-priority');
                $priority = $priorityText === '' || preg_match('/^-?[0-9]+$/', $priorityText) === 1 ? ($priorityText === '' ? null : (int) $priorityText) : null;
                if ($priorityText !== '' && $priority === null) {
                    $this->addUnresolved('DYNAMIC_DECORATION_PRIORITY', $file, $line, 'Decoration priority is not a valid integer literal.');
                }
                $details = ['id' => $id, 'class' => $class, 'arguments' => [], 'tags' => [], 'decorates' => $serviceNode->getAttribute('decorates') ?: null, 'decoration_priority' => $priority, 'path' => $file->path, 'line' => $line];
                foreach ($serviceNode->childNodes as $child) {
                    if (!$child instanceof DOMElement) {
                        continue;
                    }
                    if ($child->tagName === 'argument') {
                        if ($child->childElementCount > 0) {
                            $this->addUnresolved('UNSUPPORTED_XML_SERVICE_ARGUMENT', $file, max(1, $child->getLineNo()), 'Nested service argument structures are outside the supported XML subset.');
                            continue;
                        }
                        if ($child->getAttribute('type') === 'service' && $child->getAttribute('id') === '') {
                            $this->addUnresolved('INVALID_XML_SERVICE_REFERENCE', $file, max(1, $child->getLineNo()), 'Service argument reference has no service ID.');
                        }
                        $details['arguments'][] = ['type' => $child->getAttribute('type') ?: 'value', 'value' => $child->getAttribute('type') === 'service' ? $child->getAttribute('id') : trim($child->textContent), 'key' => $child->getAttribute('key') ?: null];
                    } elseif ($child->tagName === 'tag') {
                        $attributes = [];
                        foreach ($child->attributes as $attribute) {
                            if ($attribute->name !== 'name') {
                                $attributes[$attribute->name] = $attribute->value;
                            }
                        }
                        $details['tags'][] = ['name' => $child->getAttribute('name'), 'attributes' => $attributes];
                    }
                }
                $serviceEndLine = $line;
                foreach ($serviceNode->childNodes as $child) {
                    if ($child instanceof DOMElement) {
                        $serviceEndLine = max($serviceEndLine, $child->getLineNo());
                    }
                }
                $serviceFact = $this->addFact('SHOPWARE_SERVICE', $id, $file, $line, $serviceEndLine, ['class' => $class, 'decorates' => $details['decorates'], 'decoration_priority' => $details['decoration_priority']]);
                $details['fact_id'] = $serviceFact->id;
                $services[] = $details;
            }
        }
        usort($services, static fn (array $a, array $b): int => [$a['path'], $a['id']] <=> [$b['path'], $b['id']]);
        usort($inventory, static fn (array $a, array $b): int => [$a['path'], $a['type']] <=> [$b['path'], $b['type']]);
        return [$services, $inventory];
    }

    /** @param list<IndexedFile> $files
     *  @return list<array<string, mixed>>
     */
    private function readConfiguration(array $files, PlatformSelection $selection): array
    {
        if ($selection === PlatformSelection::None) {
            return [];
        }
        $result = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Xml || strtolower($file->path) !== 'resources/config/config.xml') {
                continue;
            }
            $document = $this->loadXml($file);
            if ($document === null) {
                continue;
            }
            foreach ($document->getElementsByTagName('input-field') as $field) {
                $name = $field->getAttribute('name');
                if (trim($name) === '') {
                    $this->addUnresolved('CONFIGURATION_FIELD_WITHOUT_NAME', $file, $field->getLineNo(), 'Configuration field has no literal name.');
                    continue;
                }
                $type = $field->getAttribute('type') ?: null;
                $labels = [];
                foreach ($field->getElementsByTagName('label') as $labelNode) {
                    $labels[$labelNode->getAttribute('lang') ?: 'default'] = trim($labelNode->textContent);
                }
                $defaults = $field->getElementsByTagName('defaultValue');
                $hasDefault = $defaults->length > 0;
                $defaultNode = $defaults->item(0);
                $defaultValue = $defaultNode instanceof DOMElement ? trim($defaultNode->textContent) : null;
                $fieldEndLine = max(1, $field->getLineNo());
                foreach ($field->childNodes as $child) {
                    if ($child instanceof DOMElement) {
                        $fieldEndLine = max($fieldEndLine, $child->getLineNo());
                    }
                }
                $fact = $this->addFact('PLUGIN_CONFIGURATION_FIELD', $name, $file, max(1, $field->getLineNo()), $fieldEndLine, ['type' => $type, 'has_default' => $hasDefault]);
                $result[] = ['name' => $name, 'type' => $type, 'labels' => $labels, 'has_default' => $hasDefault, 'default_value' => $defaultValue, 'path' => $file->path, 'line' => max(1, $field->getLineNo()), 'fact_id' => $fact->id];
            }
        }
        usort($result, static fn (array $a, array $b): int => [$a['path'], $a['name']] <=> [$b['path'], $b['name']]);
        return $result;
    }

    /** @param list<IndexedFile> $files
     *  @param list<array<string, mixed>> $services
     *  @return list<array<string, mixed>>
     */
    private function readSubscribers(array $files, array $services): array
    {
        $registered = [];
        foreach ($services as $service) {
            if (is_string($service['class'] ?? null)) {
                $registered[strtolower($service['class'])][] = $service['id'];
            }
        }
        $subscribers = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Php) {
                continue;
            }
            $nodes = $this->resolvedPhpAst($file);
            if ($nodes === null) {
                continue;
            }
            $walk = function (array $nodes) use (&$walk, &$subscribers, $file, $registered): void {
                foreach ($nodes as $node) {
                    if ($node instanceof Stmt\Class_ && $node->name !== null) {
                        $className = ($node->namespacedName ?? $node->name)->toString();
                        $implements = array_filter($node->implements, static fn (Name $name): bool => ($name->getAttribute('resolvedName') instanceof Name ? $name->getAttribute('resolvedName')->toString() : $name->toString()) === self::SUBSCRIBER_INTERFACE);
                        if ($implements !== []) {
                            $method = null;
                            foreach ($node->stmts as $statement) {
                                if ($statement instanceof Stmt\ClassMethod && strtolower($statement->name->toString()) === 'getsubscribedevents') {
                                    $method = $statement;
                                }
                            }
                            if ($method === null) {
                                $this->addUnresolved('MISSING_SUBSCRIBED_EVENTS_METHOD', $file, $node->getStartLine(), 'Subscriber class has no statically declared getSubscribedEvents() method.');
                            }
                            $constants = [];
                            foreach ($node->stmts as $member) {
                                if ($member instanceof Stmt\ClassConst) {
                                    foreach ($member->consts as $constant) {
                                        if ($constant->value instanceof Node\Scalar\String_) {
                                            $constants[$constant->name->toString()] = $constant->value->value;
                                        }
                                    }
                                }
                            }
                            $subs = $method === null ? [] : $this->staticSubscriptions($method, $file, $constants, $className);
                            $registrationIds = $registered[strtolower($className)] ?? [];
                            $fact = $this->addFact('EVENT_SUBSCRIBER_IMPLEMENTATION', $className, $file, max(1, $node->getStartLine()), max(1, $node->getEndLine()), ['interface' => self::SUBSCRIBER_INTERFACE, 'registered' => $registrationIds !== []]);
                            $subscribers[] = ['class' => $className, 'interface' => self::SUBSCRIBER_INTERFACE, 'subscriptions' => $subs, 'registered' => $registrationIds !== [], 'registration_service_ids' => $registrationIds, 'path' => $file->path, 'line' => max(1, $node->getStartLine()), 'fact_id' => $fact->id];
                        }
                    }
                    if ($node instanceof Stmt\Namespace_ || $node instanceof Stmt\ClassLike) {
                        $walk($node->stmts ?? []);
                    }
                }
            };
            $walk($nodes);
        }
        usort($subscribers, static fn (array $a, array $b): int => [$a['path'], $a['class']] <=> [$b['path'], $b['class']]);
        return $subscribers;
    }

    /**
     * @param array<string, string> $constants
     * @return list<array{event: string, handler: ?string, priority: ?int, path: string, line: int, fact_id: string}>
     */
    private function staticSubscriptions(Stmt\ClassMethod $method, IndexedFile $file, array $constants, string $ownerClass): array
    {
        $result = [];
        $staticReturnSeen = false;
        foreach ($method->stmts ?? [] as $statement) {
            if (!$statement instanceof Stmt\Return_) {
                continue;
            }
            $staticReturnSeen = true;
            if (!$statement->expr instanceof Expr\Array_) {
                $this->addUnresolved('DYNAMIC_SUBSCRIBED_EVENTS', $file, $statement->getStartLine(), 'getSubscribedEvents() returns a non-literal event map.');
                continue;
            }
            foreach ($statement->expr->items as $item) {
                if ($item->key === null) {
                    $this->addUnresolved('DYNAMIC_SUBSCRIBED_EVENT', $file, $item->getStartLine(), 'Subscriber event map contains an entry without a static event key.');
                    continue;
                }
                $event = $this->staticEventName($item->key, $constants, $ownerClass);
                if ($event === null || trim($event) === '') {
                    $this->addUnresolved('DYNAMIC_SUBSCRIBED_EVENT', $file, $item->getStartLine(), 'Subscriber event identifier is not a statically supported string or class constant.');
                    continue;
                }
                $handler = null;
                $priority = null;
                if ($item->value instanceof Node\Scalar\String_) {
                    $handler = trim($item->value->value) === '' ? null : $item->value->value;
                } elseif ($item->value instanceof Expr\Array_) {
                    $handlerValue = $item->value->items[0]->value ?? null;
                    $priorityValue = $item->value->items[1]->value ?? null;
                    $handler = $handlerValue instanceof Node\Scalar\String_ && trim($handlerValue->value) !== '' ? $handlerValue->value : null;
                    $priority = $priorityValue instanceof Node\Scalar\Int_ ? $priorityValue->value : null;
                    if ($handler === null || ($priorityValue !== null && $priority === null)) {
                        $this->addUnresolved('DYNAMIC_SUBSCRIBED_HANDLER', $file, $item->getStartLine(), 'Subscriber handler or priority is not a supported literal.');
                    }
                } else {
                    $this->addUnresolved('DYNAMIC_SUBSCRIBED_HANDLER', $file, $item->getStartLine(), 'Subscriber handler is not a supported literal.');
                }
                $fact = $this->addFact('EVENT_SUBSCRIPTION_DECLARATION', $event, $file, max(1, $item->getStartLine()), max(1, $item->getEndLine()), ['handler' => $handler, 'priority' => $priority]);
                $result[] = ['event' => $event, 'handler' => $handler, 'priority' => $priority, 'path' => $file->path, 'line' => max(1, $item->getStartLine()), 'fact_id' => $fact->id];
            }
        }
        if (!$staticReturnSeen) {
            $this->addUnresolved('DYNAMIC_SUBSCRIBED_EVENTS', $file, $method->getStartLine(), 'getSubscribedEvents() has no top-level literal return map.');
        }
        return $result;
    }

    /** @param list<IndexedFile> $files
     *  @return list<array{method: string, key: string, path: string, line: int, fact_id: string}>
     */
    private function readSystemConfigAccesses(array $files): array
    {
        $result = [];
        foreach ($files as $file) {
            if ($file->type !== SourceFileType::Php) {
                continue;
            }
            $nodes = $this->resolvedPhpAst($file);
            if ($nodes === null) {
                continue;
            }
            $walk = function (array $nodes) use (&$walk, &$result, $file): void {
                foreach ($nodes as $node) {
                    if ($node instanceof Stmt\ClassLike) {
                        $variables = [];
                        foreach ($node->stmts ?? [] as $member) {
                            if ($member instanceof Stmt\Property && $this->isSystemConfigType($member->type)) {
                                foreach ($member->props as $property) {
                                    $variables[$property->name->toString()] = true;
                                }
                            }
                            if ($member instanceof Stmt\ClassMethod && strtolower($member->name->toString()) === '__construct') {
                                foreach ($member->params as $parameter) {
                                    if ($this->isSystemConfigType($parameter->type) && $parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                                        $variables[$parameter->var->name] = true;
                                    }
                                }
                            }
                        }
                        $classWalk = function (array $classNodes) use (&$classWalk, &$result, $file, $variables): void {
                            foreach ($classNodes as $child) {
                                if ($child instanceof Expr\MethodCall && $child->name instanceof Node\Identifier && isset($variables[$this->configReceiverName($child->var) ?? ''])) {
                                    $methodName = $child->name->toString();
                                    $argument = $child->args[0]->value ?? null;
                                    if ($argument instanceof Node\Scalar\String_ && trim($argument->value) !== '') {
                                        $fact = $this->addFact('SYSTEM_CONFIG_KEY_ACCESS', $argument->value, $file, max(1, $child->getStartLine()), max(1, $child->getEndLine()), ['method' => $methodName]);
                                        $result[] = ['method' => $methodName, 'key' => $argument->value, 'path' => $file->path, 'line' => max(1, $child->getStartLine()), 'fact_id' => $fact->id];
                                    } else {
                                        $this->addUnresolved('DYNAMIC_SYSTEM_CONFIG_KEY', $file, $child->getStartLine(), 'SystemConfigService key is not a string literal.');
                                    }
                                }
                                if ($child instanceof Node && !$child instanceof Stmt\ClassLike) {
                                    foreach ($child->getSubNodeNames() as $subName) {
                                        $subNode = $child->$subName;
                                        if ($subNode instanceof Node) {
                                            $classWalk([$subNode]);
                                        } elseif (is_array($subNode)) {
                                            $classWalk(array_values(array_filter($subNode, static fn ($value): bool => $value instanceof Node)));
                                        }
                                    }
                                }
                            }
                        };
                        $classWalk($node->stmts ?? []);
                        continue;
                    }
                    if ($node instanceof Stmt\Namespace_) {
                        $walk($node->stmts);
                    }
                }
            };
            $walk($nodes);
        }
        usort($result, static fn (array $a, array $b): int => [$a['path'], $a['line'], $a['key']] <=> [$b['path'], $b['line'], $b['key']]);
        return $result;
    }

    private function isSystemConfigType(Node|null $type): bool
    {
        if (!$type instanceof Name) {
            return false;
        }
        $resolved = $type->getAttribute('resolvedName');
        $name = $resolved instanceof Name ? $resolved->toString() : $type->toString();
        return strcasecmp(ltrim($name, '\\'), 'Shopware\\Core\\System\\SystemConfig\\SystemConfigService') === 0;
    }

    /**
     * Parse and resolve names once per indexed byte snapshot for all platform analyzers.
     *
     * @return list<Stmt>|null Null means the snapshot could not produce a usable AST.
     */
    private function resolvedPhpAst(IndexedFile $file): ?array
    {
        $key = $file->path . "\0" . $file->sha256;
        if (array_key_exists($key, $this->resolvedPhpAsts)) {
            return $this->resolvedPhpAsts[$key];
        }
        try {
            $statements = (new ParserFactory())->createForNewestSupportedVersion()->parse($file->sourceBytes());
            if ($statements === null) {
                return $this->resolvedPhpAsts[$key] = null;
            }
            $resolvedStatements = array_values((new NodeTraverser(new NameResolver(null, ['replaceNodes' => false])))->traverse($statements));
            foreach ($resolvedStatements as $statement) {
                if (!$statement instanceof Stmt) {
                    return $this->resolvedPhpAsts[$key] = null;
                }
            }

            return $this->resolvedPhpAsts[$key] = $resolvedStatements;
        } catch (Throwable) {
            return $this->resolvedPhpAsts[$key] = null;
        }
    }

    private function configReceiverName(Expr $receiver): ?string
    {
        if ($receiver instanceof Expr\Variable && is_string($receiver->name)) {
            return $receiver->name;
        }
        if ($receiver instanceof Expr\PropertyFetch
            && $receiver->var instanceof Expr\Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier) {
            return $receiver->name->toString();
        }
        return null;
    }

    /** @param array<string, string> $constants */
    private function staticEventName(Expr $expr, array $constants, string $ownerClass): ?string
    {
        if ($expr instanceof Node\Scalar\String_) {
            return $expr->value;
        }
        if ($expr instanceof Expr\ClassConstFetch && $expr->name instanceof Node\Identifier && $expr->class instanceof Name) {
            if (strtolower($expr->name->toString()) !== 'class') {
                $className = strtolower($expr->class->toString());
                $resolved = $expr->class->getAttribute('resolvedName');
                if ($className === 'self' || $className === 'static' || ($resolved instanceof Name && strcasecmp(ltrim($resolved->toString(), '\\'), ltrim($ownerClass, '\\')) === 0)) {
                    return $constants[$expr->name->toString()] ?? null;
                }
                return null;
            }
            $resolved = $expr->class->getAttribute('resolvedName');
            return $resolved instanceof Name ? $resolved->toString() : $expr->class->toString();
        }
        return null;
    }

    private function loadXml(IndexedFile $file): ?DOMDocument
    {
        $bytes = $file->sourceBytes();
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $bytes) === 1) {
            $this->addUnresolved('XML_DTD_OR_ENTITY_REJECTED', $file, 1, 'DTD and entity declarations are not processed.');
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            $loaded = $document->loadXML($bytes, LIBXML_NONET | LIBXML_COMPACT);
            if (!$loaded) {
                $errors = libxml_get_errors();
                $this->addUnresolved('MALFORMED_XML', $file, $errors[0]->line ?? 1, 'XML configuration could not be parsed.');
                return null;
            }
            return $document;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /** @param array<string, mixed> $details */
    /** @param array<string, mixed> $details */
    private function addFact(string $kind, string $name, IndexedFile $file, int $line, ?int $endLine = null, array $details = []): Fact
    {
        [$fact, $evidence] = $this->evidenceFactory->create($file, $kind, $name, max(1, $line), max(max(1, $line), $endLine ?? $line), $details);
        $this->facts[] = $fact;
        $this->evidence[] = $evidence;

        return $fact;
    }

    private function addUnresolved(string $kind, IndexedFile $file, int $line, string $reason): void
    {
        if ($file->lineCount < 1) {
            return;
        }
        $this->unresolved[] = new UnresolvedReference($kind, $file->path, min(max(1, $line), $file->lineCount), $reason);
    }

    private function jsonKeyLine(string $json, string $key): int
    {
        $position = strpos($json, '"' . $key . '"');
        return $position === false ? 1 : substr_count(substr($json, 0, $position), "\n") + 1;
    }

    private function sortOutput(): void
    {
        usort($this->facts, static fn (Fact $a, Fact $b): int => strcmp($a->id, $b->id));
        usort($this->evidence, static fn (Evidence $a, Evidence $b): int => [$a->path, $a->startLine, $a->id] <=> [$b->path, $b->startLine, $b->id]);
        usort($this->unresolved, static fn (UnresolvedReference $a, UnresolvedReference $b): int => [$a->path, $a->line, $a->kind] <=> [$b->path, $b->line, $b->kind]);
    }
}
