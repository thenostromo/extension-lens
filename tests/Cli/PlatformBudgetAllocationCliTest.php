<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Cli;

use ExtensionLens\Application\ApplicationFactory;
use ExtensionLens\Source\ScanLimits;
use Opis\JsonSchema\Resolvers\SchemaResolver;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class PlatformBudgetAllocationCliTest extends TestCase
{
    public function testPlatformDeclarationsSurviveGenericAndServiceFactSaturationWithinGlobalBudget(): void
    {
        $target = sys_get_temp_dir() . '/extension-lens-budget-stress-' . bin2hex(random_bytes(5));
        mkdir($target);
        file_put_contents($target . '/composer.json', json_encode([
            'name' => 'fixture/budget-stress',
            'type' => 'shopware-platform-plugin',
            'require' => ['shopware/core' => '^6.7'],
            'extra' => ['shopware-plugin-class' => 'Fixture\\Plugin'],
        ], JSON_THROW_ON_ERROR));

        for ($index = 0; $index < 220; ++$index) {
            file_put_contents($target . sprintf('/A%03d.php', $index), sprintf(
                "<?php namespace Generic\\Fixture; final class Item%d { public function run%d(): string { return 'item'; } public function extra%d(): void {} }\n",
                $index,
                $index,
                $index,
            ));
        }

        file_put_contents($target . '/ZPlatform.php', <<<'PHP'
<?php
namespace Fixture;

#[\Symfony\Component\Routing\Attribute\Route('/fixture')]
final class Controller
{
    #[\Symfony\Component\Routing\Attribute\Route('/entry', name: 'fixture.entry', methods: ['GET'])]
    public function entry(): void {}
}

final class Plugin extends \Shopware\Core\Framework\Plugin {}

final class Subscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return ['fixture.event' => 'handle']; }
    public function handle(): void {}
}

#[\Symfony\Component\Console\Attribute\AsCommand(name: 'fixture:run')]
final class FixtureCommand extends \Symfony\Component\Console\Command\Command {}

final class FixtureTask extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask
{
    public static function getTaskName(): string { return 'fixture.task'; }
}

final class FixtureTaskHandler extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler
{
    public function run(): void {}
}

final class FixtureMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    public function getCreationTimestamp(): int { return 20260101000000; }
    public function update(\Doctrine\DBAL\Connection $connection): void { $connection->executeStatement('CREATE TABLE fixture (id INT)'); }
    public function updateDestructive(\Doctrine\DBAL\Connection $connection): void {}
}

final class FixtureDefinition extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public const ENTITY_NAME = 'fixture_entity';
    public function getEntityName(): string { return self::ENTITY_NAME; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection
    {
        return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField('fixture_label', 'label'),
        ]);
    }
}
PHP);

        $services = ['<?xml version="1.0"?><container xmlns="http://symfony.com/schema/dic/services"><services>'];
        for ($index = 0; $index < 180; ++$index) {
            $services[] = sprintf('<service id="fixture.service.%03d" class="Fixture\\Service%03d"/>', $index, $index);
        }
        $services[] = '</services></container>';
        mkdir($target . '/Resources/config', 0777, true);
        file_put_contents($target . '/Resources/config/services.xml', implode('', $services));

        $limits = new ScanLimits(maxVisitedEntries: 1000, maxIndexedFiles: 500, maxFileBytes: 1_048_576, maxTotalBytes: 8_000_000, maxDirectoryDepth: 32, maxFacts: 1000, maxUnresolved: 1000);
        try {
            $jsonTester = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
            self::assertSame(0, $jsonTester->run(['command' => 'analyze', 'target' => $target, '--platform' => 'shopware']));
            $report = json_decode($jsonTester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame('PARTIAL', $report['analysis']['status']);
            self::assertGreaterThan(0, $report['coverage']['facts']);
            self::assertGreaterThan(0, $report['coverage']['platform_facts']);
            self::assertSame(650, $report['coverage']['facts'] - $report['coverage']['platform_facts'], 'Generic facts should stop at their allocated quota while the platform reserve remains available.');
            self::assertGreaterThan(0, $report['coverage']['platform_limit_issues'], 'Service saturation must be visible as partial platform coverage.');
            self::assertLessThanOrEqual(1000, count($report['facts']));
            self::assertLessThanOrEqual(1000, count($report['unresolved']));
            self::assertLessThanOrEqual(1000, count($report['evidence']));
            self::assertSame(count($report['facts']), count($report['evidence']));
            self::assertSame('fixture/budget-stress', $report['platform']['plugin_metadata']['package_name']);
            self::assertNotEmpty($report['platform']['plugin_metadata']['fact_ids']);
            self::assertNotEmpty($report['platform']['routes']);
            self::assertNotEmpty($report['platform']['subscribers']);
            self::assertNotEmpty($report['platform']['commands']);
            self::assertNotEmpty($report['platform']['scheduled_tasks']);
            self::assertNotEmpty($report['platform']['migrations']);
            self::assertNotEmpty($report['platform']['dal']);
            self::assertLessThanOrEqual(87, count(array_filter($report['facts'], static fn (array $fact): bool => str_starts_with($fact['kind'], 'SERVICE_'))));
            $this->assertNoDanglingReferences($report);
            $this->assertValidSchema(json_decode($jsonTester->getDisplay(), flags: JSON_THROW_ON_ERROR), 4);

            $repeat = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
            self::assertSame(0, $repeat->run(['command' => 'analyze', 'target' => $target, '--platform' => 'shopware']));
            self::assertSame($jsonTester->getDisplay(), $repeat->getDisplay());

            foreach ([
                ['--semantic' => 'static'],
                ['--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-model', '--ai-preview' => true],
                ['--semantic' => 'static', '--qa' => 'static'],
            ] as $options) {
                $extended = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
                self::assertSame(0, $extended->run(['command' => 'analyze', 'target' => $target, '--platform' => 'shopware', ...$options]));
                $extendedReport = json_decode($extended->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
                $version = isset($options['--qa']) && $options['--qa'] === 'static' ? 7 : (isset($options['--ai-preview']) ? 6 : 5);
                $this->assertNoDanglingReferences($extendedReport);
                $this->assertValidSchema(json_decode($extended->getDisplay(), flags: JSON_THROW_ON_ERROR), $version);
            }
        } finally {
            $this->removeTree($target);
        }
    }

    public function testPlatformNoneUsesFullConfiguredGenericBudgetAndNonShopwareStillGetsUsefulSourceFacts(): void
    {
        $limits = new ScanLimits(maxFacts: 12, maxUnresolved: 6);
        $sourceOnly = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
        self::assertSame(0, $sourceOnly->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--platform' => 'none',
        ]));
        $sourceReport = json_decode($sourceOnly->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertLessThanOrEqual(12, count($sourceReport['facts']));
        self::assertSame('NOT_REQUESTED', $sourceReport['platform']['detection']['status']);
        self::assertSame(0, $sourceReport['coverage']['platform_facts']);

        $nonShopware = sys_get_temp_dir() . '/extension-lens-non-shopware-budget-' . bin2hex(random_bytes(5));
        mkdir($nonShopware);
        file_put_contents($nonShopware . '/example.php', '<?php namespace Plain; final class Example { public function run(): void {} }');
        try {
            $tester = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
            self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => $nonShopware, '--platform' => 'auto']));
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertNotEmpty($report['facts']);
            self::assertSame('ABSENT', $report['platform']['detection']['status']);
            self::assertLessThanOrEqual(12, count($report['facts']));
        } finally {
            $this->removeTree($nonShopware);
        }
    }

    public function testZeroOutputBudgetsRemainZeroWithoutBreakingCliStatus(): void
    {
        $limits = new ScanLimits(maxFacts: 0, maxUnresolved: 0);
        $tester = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
        self::assertSame(0, $tester->run([
            'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration', '--platform' => 'shopware',
        ]));
        $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('PARTIAL', $report['analysis']['status']);
        self::assertSame([], $report['facts']);
        self::assertSame([], $report['evidence']);
        self::assertLessThanOrEqual(0, count($report['unresolved']));
        self::assertSame(0, $report['coverage']['platform_facts']);
    }

    public function testXmlYamlAndPhpServiceDiagnosticsShareTheirCapWithoutStarvingRouteDiagnostics(): void
    {
        $target = sys_get_temp_dir() . '/extension-lens-service-unresolved-budget-' . bin2hex(random_bytes(5));
        mkdir($target);
        file_put_contents($target . '/composer.json', json_encode([
            'name' => 'fixture/service-unresolved-budget',
            'type' => 'shopware-platform-plugin',
            'require' => ['shopware/core' => '^6.7'],
            'extra' => ['shopware-plugin-class' => 'Fixture\\Plugin'],
        ], JSON_THROW_ON_ERROR));

        for ($index = 0; $index < 5; ++$index) {
            $xmlDirectory = $target . '/xml' . $index;
            mkdir($xmlDirectory);
            file_put_contents($xmlDirectory . '/services.xml', sprintf(
                '<container xmlns="http://symfony.com/schema/dic/services" xmlns:foreign="urn:fixture"><services><foreign:service id="fixture.foreign.%d"/><service id="fixture.dynamic.%d" class="Fixture\\Service" abstract="%%env(FLAG_%%d)%%"/></services></container>',
                $index,
                $index,
                $index,
            ));
        }

        for ($index = 0; $index < 10; ++$index) {
            $yamlDirectory = $target . '/yaml' . $index;
            mkdir($yamlDirectory);
            file_put_contents($yamlDirectory . '/services.yaml', "services: [broken\n");
        }

        mkdir($target . '/Resources/config', 0777, true);
        $phpAssignments = [];
        for ($index = 0; $index < 10; ++$index) {
            $phpAssignments[] = '$services = $unknown' . $index . ';';
        }
        file_put_contents($target . '/Resources/config/services.php', "<?php\nreturn static function (\\Symfony\\Component\\DependencyInjection\\Loader\\Configurator\\ContainerConfigurator \$container): void {\n\$services = \$container->services();\n" . implode("\n", $phpAssignments) . "\n};\n");
        mkdir($target . '/src', 0777, true);
        file_put_contents($target . '/src/Controller.php', <<<'PHP'
<?php
namespace Fixture;
use Symfony\Component\Routing\Attribute\Route;
final class Controller
{
    #[Route(path: $dynamicPath)]
    public function entry(): void {}
}
PHP);

        $limits = new ScanLimits(maxVisitedEntries: 1000, maxIndexedFiles: 500, maxFileBytes: 1_048_576, maxTotalBytes: 8_000_000, maxDirectoryDepth: 32, maxFacts: 1000, maxUnresolved: 100);
        try {
            $tester = new ApplicationTester((new ApplicationFactory(scanLimits: $limits))->create());
            self::assertSame(0, $tester->run(['command' => 'analyze', 'target' => $target, '--platform' => 'shopware']));
            $report = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            $serviceKinds = [
                'FOREIGN_NAMESPACE_SERVICE_DECLARATION',
                'DYNAMIC_ABSTRACT_SERVICE',
                'MALFORMED_YAML_SERVICE_CONFIGURATION',
                'AMBIGUOUS_PHP_SERVICE_BINDING',
            ];
            $serviceDiagnostics = array_values(array_filter($report['unresolved'], static fn (array $item): bool => in_array($item['kind'], $serviceKinds, true)));

            self::assertCount(25, $serviceDiagnostics, 'The service-origin cap is 25% of the platform unresolved capacity.');
            self::assertContains('FOREIGN_NAMESPACE_SERVICE_DECLARATION', array_column($serviceDiagnostics, 'kind'));
            self::assertContains('DYNAMIC_ABSTRACT_SERVICE', array_column($serviceDiagnostics, 'kind'));
            self::assertContains('MALFORMED_YAML_SERVICE_CONFIGURATION', array_column($serviceDiagnostics, 'kind'));
            self::assertContains('AMBIGUOUS_PHP_SERVICE_BINDING', array_column($serviceDiagnostics, 'kind'));
            self::assertContains('DYNAMIC_ROUTE_PATH', array_column($report['unresolved'], 'kind'), 'A non-service integration diagnostic must remain available after service saturation.');
            self::assertLessThanOrEqual(100, count($report['unresolved']));
            self::assertLessThanOrEqual(1000, count($report['facts']));
            self::assertLessThanOrEqual(1000, count($report['evidence']));
            self::assertGreaterThan(0, $report['coverage']['platform_limit_issues']);
            self::assertSame('PARTIAL', $report['analysis']['status']);
            $this->assertNoDanglingReferences($report);
            $this->assertValidSchema(json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR), 4);
        } finally {
            $this->removeTree($target);
        }
    }

    private function assertValidSchema(object $report, int $version): void
    {
        $root = dirname(__DIR__, 2);
        $schemaFile = $version === 5 ? 'report-v5.0.1.schema.json' : ($version === 7 ? 'report-v7.0.1.schema.json' : 'report-v' . $version . '.schema.json');
        $schema = json_decode(file_get_contents($root . '/docs/schemas/' . $schemaFile), flags: JSON_THROW_ON_ERROR);
        $validator = new Validator();
        if ($version >= 6) {
            $resolver = new SchemaResolver();
            foreach (range(1, $version - 1) as $referenceVersion) {
                $referenceFile = $referenceVersion === 5 ? 'report-v5.0.1.schema.json' : 'report-v' . $referenceVersion . '.schema.json';
                $reference = json_decode(file_get_contents($root . '/docs/schemas/' . $referenceFile), flags: JSON_THROW_ON_ERROR);
                $resolver->registerRaw($reference);
                if ($referenceVersion === 4) {
                    $resolver->registerRaw(json_decode(file_get_contents($root . '/docs/schemas/report-v5.0.1.schema.json'), flags: JSON_THROW_ON_ERROR));
                }
            }
            $validator->setResolver($resolver);
        }
        $result = $validator->validate($report, $schema);
        $error = $result->error();
        self::assertTrue($result->isValid(), 'Generated v' . $version . ' report must validate against its active schema revision. ' . ($error === null ? '' : $this->describeError($error)));
    }

    private function describeError(\Opis\JsonSchema\Errors\ValidationError $error): string
    {
        $description = implode('.', $error->data()->fullPath()) . ' ' . $error->keyword() . ' ' . json_encode($error->args());
        foreach (array_slice($error->subErrors(), 0, 4) as $child) {
            $description .= ' [' . $this->describeError($child) . ']';
        }

        return $description;
    }

    /** @param array<string, mixed> $report */
    private function assertNoDanglingReferences(array $report): void
    {
        $upstream = is_array($report['upstream_report'] ?? null) ? $report['upstream_report'] : $report;
        $factIds = array_fill_keys(array_column($upstream['facts'] ?? [], 'id'), true);
        $evidenceIds = array_fill_keys(array_column($upstream['evidence'] ?? [], 'id'), true);
        foreach ($this->collectReferences($report, 'fact-') as $id) {
            self::assertArrayHasKey($id, $factIds, 'A report layer must not reference an omitted direct fact.');
        }
        foreach ($this->collectReferences($report, 'ev-') as $id) {
            self::assertArrayHasKey($id, $evidenceIds, 'A report layer must not reference omitted evidence.');
        }
    }

    /** @param array<mixed> $value
     *  @return list<string>
     */
    private function collectReferences(array $value, string $prefix): array
    {
        $references = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                $references = [...$references, ...$this->collectReferences($item, $prefix)];
            } elseif (is_string($item) && str_starts_with($item, $prefix) && preg_match('/^' . preg_quote($prefix, '/') . '[a-f0-9]{64}$/D', $item) === 1) {
                $references[] = $item;
            }
        }

        return array_values(array_unique($references));
    }

    private function removeTree(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        foreach (new \FilesystemIterator($directory) as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                $this->removeTree($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }
        rmdir($directory);
    }
}
