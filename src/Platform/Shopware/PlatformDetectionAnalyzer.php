<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Analysis\SourceAnalysisResult;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\SourceFileType;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;

/** Determines the presence of explicit Shopware declarations without inferring runtime compatibility. */
final class PlatformDetectionAnalyzer
{
    private const string PLUGIN_BASE = 'Shopware\\Core\\Framework\\Plugin';

    /** @param array<string, mixed> $metadata
     *  @return array{status: string, indicators: list<string>, missing: list<string>, fact_ids: array<string, string>, coverage_complete: bool}
     */
    public function analyze(SourceAnalysisResult $source, array $metadata, PlatformAnalysisContext $context, ShopwarePhpParser $parser): array
    {
        $typeDeclared = ($metadata['type'] ?? null) === 'shopware-platform-plugin';
        $pluginDeclared = is_string($metadata['plugin_class'] ?? null) && trim($metadata['plugin_class']) !== '';
        $coreRequired = isset($metadata['dependencies']['shopware/core']);
        $classInheritance = [];
        $matchingDeclaredClass = false;
        foreach ($source->ast->sourceIndex->files as $file) {
            if ($file->type !== SourceFileType::Php || ($nodes = $parser->parse($file)) === null) {
                continue;
            }
            foreach ($parser->descendants($nodes) as $node) {
                if (!$node instanceof Stmt\Class_ || $node->name === null || $node->extends === null) {
                    continue;
                }
                $base = $node->extends->getAttribute('resolvedName');
                $baseName = $base instanceof Name ? $base->toString() : $node->extends->toString();
                if (strcasecmp(ltrim($baseName, '\\'), self::PLUGIN_BASE) !== 0) {
                    continue;
                }
                $className = ($node->namespacedName ?? $node->name)->toString();
                $classInheritance[] = [$file, max(1, $node->getStartLine()), max(1, $node->getEndLine()), $className];
                if ($pluginDeclared && strcasecmp(ltrim((string) $metadata['plugin_class'], '\\'), ltrim($className, '\\')) === 0) {
                    $matchingDeclaredClass = true;
                }
            }
        }
        $indicators = [];
        foreach ([[$typeDeclared, 'COMPOSER_PLUGIN_TYPE'], [$pluginDeclared, 'COMPOSER_PLUGIN_CLASS'], [$coreRequired, 'SHOPWARE_CORE_DEPENDENCY'], [$classInheritance !== [], 'SHOPWARE_PLUGIN_INHERITANCE']] as [$present, $name]) {
            if ($present) {
                $indicators[] = $name;
            }
        }
        $completeCoverage = $source->status === AnalysisStatus::Complete;
        $composerReadable = ($metadata['composer_readable'] ?? false) === true;
        $status = $typeDeclared && $pluginDeclared && $matchingDeclaredClass
            ? 'CONFIRMED'
            : ($indicators === [] && $composerReadable && $completeCoverage ? 'ABSENT' : 'INCOMPLETE');
        $missing = [];
        foreach ([['COMPOSER_PLUGIN_TYPE', $typeDeclared], ['COMPOSER_PLUGIN_CLASS', $pluginDeclared], ['DECLARED_PLUGIN_CLASS_INHERITS_SHOPWARE_PLUGIN', $matchingDeclaredClass]] as [$name, $present]) {
            if (!$present) {
                $missing[] = $name;
            }
        }
        if (!$composerReadable) {
            $missing[] = 'COMPOSER_MANIFEST_UNREADABLE_OR_MISSING';
        }
        if (!$completeCoverage) {
            $missing[] = 'SOURCE_COVERAGE_INCOMPLETE';
        }
        $factIds = [];
        $composer = null;
        foreach ($source->ast->sourceIndex->files as $file) {
            if ($file->path === 'composer.json') {
                $composer = $file;
                break;
            }
        }
        if ($composer !== null) {
            $locator = new JsonSourceLocator();
            foreach ([['shopware-platform-plugin', 'COMPOSER_PLUGIN_TYPE', $typeDeclared], ['shopware-plugin-class', 'COMPOSER_PLUGIN_CLASS', $pluginDeclared], ['shopware/core', 'SHOPWARE_CORE_DEPENDENCY', $coreRequired]] as [$key, $kind, $present]) {
                if (!$present) {
                    continue;
                }
                $path = $kind === 'SHOPWARE_CORE_DEPENDENCY' ? ['require', 'shopware/core'] : ($kind === 'COMPOSER_PLUGIN_CLASS' ? ['extra', 'shopware-plugin-class'] : ['type']);
                $range = $locator->propertyRange($composer->sourceBytes(), ...$path);
                if ($range === null) {
                    continue;
                }
                $fact = $context->addFact('PLATFORM_INDICATOR', $kind, $composer, $range['start_line'], $range['end_line']);
                if ($fact !== null) {
                    $factIds[$kind] = $fact->id;
                }
            }
        }
        foreach ($classInheritance as [$file, $startLine, $endLine, $className]) {
            $fact = $context->addFact('PLATFORM_INDICATOR', 'SHOPWARE_PLUGIN_INHERITANCE', $file, $startLine, $endLine, ['class' => $className, 'base_class' => self::PLUGIN_BASE]);
            if ($fact !== null) {
                $factIds['SHOPWARE_PLUGIN_INHERITANCE:' . $className] = $fact->id;
            }
        }

        return ['status' => $status, 'indicators' => $indicators, 'missing' => $missing, 'fact_ids' => $factIds, 'coverage_complete' => $completeCoverage];
    }
}
