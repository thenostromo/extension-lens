<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Platform\PlatformSelection;

/** Platform-specific static findings. Data items carry IDs that link to direct facts and evidence. */
final readonly class PlatformAnalysisResult
{
    /**
     * @param array{status: string, indicators: list<string>, missing: list<string>, fact_ids: array<string, string>, coverage_complete: bool} $detection
     * @param array{package_name: ?string, declared_version: ?string, plugin_class: ?string, compatibility: array<string, string>, dependencies: array<string, string>, labels: array<string, string>, fact_ids: array<string, string>} $metadata
     * @param list<array<string, mixed>> $services
     * @param list<array<string, mixed>> $subscribers
     * @param list<array<string, mixed>> $configuration
     * @param list<array{method: string, key: string, path: string, line: int, fact_id: string}> $systemConfigAccesses
     * @param list<array{path: string, type: string, status: string}> $configurationFiles
     * @param list<Fact> $facts
     * @param list<Evidence> $evidence
     * @param list<UnresolvedReference> $unresolved
     * @param bool $limitExceeded Whether an output cap truncated platform findings.
     */
    public function __construct(
        public PlatformSelection $selection,
        public array $detection,
        public array $metadata,
        public array $services,
        public array $subscribers,
        public array $configuration,
        public array $systemConfigAccesses,
        public array $configurationFiles,
        public array $facts,
        public array $evidence,
        public array $unresolved,
        public bool $limitExceeded,
        /** @var list<array<string, mixed>> */
        public array $routes = [],
        /** @var list<array<string, mixed>> */
        public array $routeImports = [],
        /** @var list<array<string, mixed>> */
        public array $scheduledTaskHandlers = [],
        /** @var list<array<string, mixed>> */
        public array $commands = [],
        /** @var list<array<string, mixed>> */
        public array $scheduledTasks = [],
        /** @var list<array<string, mixed>> */
        public array $migrations = [],
        /** @var list<array<string, mixed>> */
        public array $dal = [],
        /** @var list<array<string, mixed>> */
        public array $lifecycle = [],
    ) {
    }
}
