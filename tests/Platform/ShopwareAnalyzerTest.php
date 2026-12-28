<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Platform;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\PlatformReport;
use ExtensionLens\Source\ScanLimits;
use ExtensionLens\Source\SourceScanner;
use FilesystemIterator;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class CountingExternalXmlWrapper
{
    public static int $openCalls = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        ++self::$openCalls;
        return false;
    }
}

final class ShopwareAnalyzerTest extends TestCase
{
    private string $fixture;

    protected function setUp(): void
    {
        $this->fixture = dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticPromotion';
    }

    public function testAnalyzesSyntheticPluginMetadataServicesSubscribersAndConfigurationWithEvidence(): void
    {
        $result = $this->analyze($this->fixture);

        self::assertSame('CONFIRMED', $result->detection['status']);
        self::assertSame('fixture/synthetic-promotion', $result->metadata['package_name']);
        self::assertSame('1.2.3', $result->metadata['declared_version']);
        self::assertSame('~6.6.0 || ~6.7.0', $result->metadata['compatibility']['shopware/core']);
        self::assertSame('Synthetic promotion', $result->metadata['labels']['en-GB']);
        self::assertCount(3, $result->services);
        $decorator = array_values(array_filter($result->services, static fn (array $service): bool => $service['decorates'] !== null))[0];
        self::assertSame('Shopware\\Core\\Checkout\\Cart\\Processor', $decorator['decorates']);
        self::assertSame(40, $decorator['decoration_priority']);
        self::assertCount(1, $result->subscribers);
        self::assertTrue($result->subscribers[0]['registered']);
        self::assertSame('STATIC_REGISTRATION_EVIDENCE', $result->subscribers[0]['registration_status']);
        self::assertSame('EXPLICIT_SERVICE_TAG', $result->subscribers[0]['registration_declarations'][0]['kind']);
        $subscriptions = $result->subscribers[0]['subscriptions'];
        self::assertSame('Shopware\\Core\\Checkout\\Cart\\Event\\CartLoadedEvent', $subscriptions[0]['event']);
        self::assertSame(17, $subscriptions[1]['priority']);
        self::assertSame('synthetic.promotion.extra', $subscriptions[2]['event']);
        self::assertSame(-23, $subscriptions[3]['priority']);
        self::assertSame('synthetic.promotion.multiple', $subscriptions[4]['event']);
        self::assertSame('onMultiSecond', $subscriptions[5]['handler']);
        self::assertSame(-3, $subscriptions[5]['priority']);
        self::assertContains('DYNAMIC_SUBSCRIBED_EVENT', array_map(static fn ($reference): string => $reference->kind, $result->unresolved));
        self::assertCount(1, $result->configuration);
        self::assertSame('promotionEnabled', $result->configuration[0]['name']);
        self::assertTrue($result->configuration[0]['has_default']);
        self::assertSame('SyntheticPromotion.config.promotionEnabled', $result->systemConfigAccesses[0]['key']);
        self::assertSame(['get'], array_values(array_unique(array_column($result->systemConfigAccesses, 'method'))));
        self::assertCount(1, $result->systemConfigAccesses, 'The literal read is kept; the first-class callable and unsupported method are ignored.');
        self::assertNotEmpty($result->unresolved, 'The dynamic config key is reported unresolved.');
        self::assertContains(['path' => 'src/Resources/config/services.yaml', 'type' => 'YAML', 'status' => 'SUPPORTED_STATIC_SUBSET'], $result->configurationFiles);
        self::assertContains(['path' => 'src/Resources/config/services.php', 'type' => 'PHP', 'status' => 'UNSUPPORTED_DECLARATIONS'], $result->configurationFiles);

        $factIds = array_fill_keys(array_map(static fn ($fact): string => $fact->id, $result->facts), true);
        foreach ([$result->services[0]['fact_id'], $result->subscribers[0]['fact_id'], $result->configuration[0]['fact_id'], $result->systemConfigAccesses[0]['fact_id']] as $id) {
            self::assertArrayHasKey($id, $factIds);
        }
        self::assertCount(count($result->facts), $result->evidence);
    }

    public function testAutoDetectionDoesNotTreatUnrelatedComposerMetadataAsShopware(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/composer.json', '{"name":"vendor/plain-library","type":"library"}');
        try {
            $result = $this->analyze($directory);
            self::assertSame('ABSENT', $result->detection['status']);
            self::assertSame([], $result->detection['indicators']);
            self::assertSame([], $result->services);
        } finally {
            unlink($directory . '/composer.json');
            rmdir($directory);
        }
    }

    public function testNoneSelectionDoesNotEmitPlatformFindings(): void
    {
        $result = $this->analyze($this->fixture, PlatformSelection::None);

        self::assertSame('NOT_REQUESTED', $result->detection['status']);
        self::assertSame([], $result->facts);
        self::assertSame([], $result->services);
        self::assertSame([], $result->configuration);
    }

    public function testShopwareCoreDependencyAloneIsAnIncompletePlatformSignal(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/composer.json', '{"name":"vendor/partial","require":{"shopware/core":"^6.6"}}');
        try {
            $result = $this->analyze($directory);
            self::assertSame('INCOMPLETE', $result->detection['status']);
            self::assertSame(['SHOPWARE_CORE_DEPENDENCY'], $result->detection['indicators']);
            self::assertNull($result->metadata['plugin_class']);
        } finally {
            unlink($directory . '/composer.json');
            rmdir($directory);
        }
    }

    public function testRejectsMalformedJsonAndXmlAndDoesNotProcessDtdEntities(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources', 0777, true);
        mkdir($directory . '/Resources/config', 0777, true);
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/composer.json', '{ invalid');
        self::assertTrue(stream_wrapper_register('extensionlens-external', CountingExternalXmlWrapper::class));
        CountingExternalXmlWrapper::$openCalls = 0;
        file_put_contents($directory . '/Resources/config/services.xml', '<services><service>');
        file_put_contents($directory . '/Resources/config/config.xml', '<!DOCTYPE config [<!ENTITY x SYSTEM "extensionlens-external://remote/secret">]><config>&x;</config>');
        file_put_contents($directory . '/src/routes.xml', '');
        file_put_contents($directory . '/Resources/config/routes.xml', "\xFF\xFE" . iconv('UTF-8', 'UTF-16LE', '<!DOCTYPE routes [<!ENTITY x SYSTEM "extensionlens-external://remote/secret">]><routes>&x;</routes>'));
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            $kinds = array_map(static fn ($reference): string => $reference->kind, $result->unresolved);
            self::assertContains('INVALID_COMPOSER_JSON', $kinds);
            self::assertContains('MALFORMED_XML', $kinds);
            self::assertContains('XML_DTD_OR_ENTITY_REJECTED', $kinds);
            self::assertContains('XML_DTD_OR_ENTITY_REJECTED', $kinds);
            self::assertSame([], $result->services);
            self::assertSame(0, CountingExternalXmlWrapper::$openCalls);
        } finally {
            stream_wrapper_unregister('extensionlens-external');
            $this->removeTree($directory);
        }
    }

    public function testEmptyServiceXmlIsHandledAsMalformedWithoutStoppingOtherAnalysis(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/composer.json', '{"name":"fixture/empty-xml","require":{"shopware/core":"^6.7"}}');
        file_put_contents($directory . '/Resources/config/services.xml', '');
        file_put_contents($directory . '/src.php', '<?php class StillIndexed {}');
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame('MALFORMED_OR_REJECTED', array_values(array_filter($result->configurationFiles, static fn (array $file): bool => $file['path'] === 'Resources/config/services.xml'))[0]['status']);
            self::assertEmpty($result->services);
            self::assertNotEmpty($result->facts, 'Composer metadata remains available after malformed XML.');
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testPlatformReportValidatesAgainstVersionThreeSchema(): void
    {
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->fixture);
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::None);
        $report = json_decode((new JsonReportRenderer())->render(new PlatformReport($this->fixture, $source, $platform)), flags: JSON_THROW_ON_ERROR);
        $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v3.schema.json'), flags: JSON_THROW_ON_ERROR);

        self::assertSame('3.0.0', $report->schema_version);
        self::assertTrue((new Validator())->validate($report, $schema)->isValid());
    }

    public function testFullReportSerializationWithAliasesAndFactoriesMatchesVersionFourSchema(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/composer.json', '{"name":"fixture/contracts","require":{"shopware/core":"^6.7"}}');
        file_put_contents($directory . '/Resources/config/services.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="http://symfony.com/schema/dic/services">
  <services>
    <service id="fixture.normal" class="Fixture\Service" autowire="true" />
    <service id="fixture.alias" alias="fixture.target" />
    <service id="fixture.factory"><factory class="Fixture\\Factory" method="build" /></service>
    <service id="fixture.factory.service"><factory service="fixture.creator" method="build" /></service>
  </services>
</container>
XML);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $json = (new JsonReportRenderer())->render(new AdvancedPlatformReport($directory, $source, $platform));
            $report = json_decode($json, flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);

            self::assertTrue((new Validator())->validate($report, $schema)->isValid());
            self::assertSame('4.0.0', $report->schema_version);
            self::assertSame(['ALIAS', 'FACTORY', 'FACTORY', 'SERVICE'], array_column($report->platform->services, 'kind'));
            self::assertNull($report->platform->services[0]->abstract);
            self::assertTrue($report->platform->services[3]->autowire);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testFactoryValidationRejectsBothSourcesAndMissingOrDynamicMethods(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="http://symfony.com/schema/dic/services">
  <services>
    <service id="fixture.both"><factory class="Fixture\\Factory" service="fixture.creator" method="build" /></service>
    <service id="fixture.missing"><factory class="Fixture\\Factory" /></service>
    <service id="fixture.dynamic"><factory service="fixture.creator" method="%factory_method%" /></service>
  </services>
</container>
XML);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertCount(0, $result->services);
            foreach ($result->services as $service) {
                self::assertSame('FACTORY', $service['kind']);
                self::assertNull($service['factory']);
            }
            self::assertContains('UNSUPPORTED_SERVICE_FACTORY', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testPhpServicesAreScopeSafeResolveCanonicalHelpersAndKeepLiteralTagsAndPriority(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.php', <<<'PHP'
<?php
namespace Fixture;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Fixture\ExampleService;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service as ref;
function service(string $id): string { return $id; }
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->set('fixture.simple', ExampleService::class)->tag('fixture.tag');
    $services->set('fixture.decorator', ExampleService::class)->decorate('fixture.base', priority: -7);
    $services->set('fixture.reference', ExampleService::class)->arg('$dependency', ref(id: 'fixture.dependency'));
    $services->set('fixture.unrelated-function', ExampleService::class)->arg('$wrong', service('not-a-service-reference'));
    $services->set('fixture.first-class-callable', ExampleService::class)->arg('$callback', ref(...));
    $services->set('fixture.unknown-constant', ExampleService::class)->arg('$value', UNKNOWN_SERVICE_VALUE);
    $services->set('fixture.non-finite', ExampleService::class)->arg('$value', 1e309);
    $rebinding = $services;
    $rebinding = dynamic_configurator();
    $rebinding->set('fixture.unknown-rebind', ExampleService::class);
    if (true) {
        $services->set('fixture.conditional', ExampleService::class);
    }
    $services->set('fixture.after-branch', ExampleService::class);
};
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $byId = [];
            foreach ($platform->services as $service) {
                $byId[$service['id']] = $service;
            }
            self::assertArrayHasKey('fixture.simple', $byId);
            self::assertSame('fixture.tag', $byId['fixture.simple']['tags'][0]['name']);
            self::assertSame([], $byId['fixture.simple']['tags'][0]['attributes']);
            self::assertSame('fixture.base', $byId['fixture.decorator']['decorates']);
            self::assertSame(-7, $byId['fixture.decorator']['decoration_priority']);
            self::assertSame('service', $byId['fixture.reference']['arguments'][0]['type']);
            self::assertSame('fixture.dependency', $byId['fixture.reference']['arguments'][0]['value']);
            self::assertNotContains('fixture.conditional', array_column($platform->services, 'id'));
            self::assertNotContains('fixture.unknown-rebind', array_column($platform->services, 'id'));
            self::assertNotContains('fixture.after-branch', array_column($platform->services, 'id'));
            self::assertSame([], $byId['fixture.unrelated-function']['arguments']);
            self::assertSame([], $byId['fixture.first-class-callable']['arguments']);
            self::assertSame([], $byId['fixture.unknown-constant']['arguments']);
            self::assertSame([], $byId['fixture.non-finite']['arguments']);
            self::assertContains('AMBIGUOUS_PHP_SERVICE_BINDING', array_map(static fn ($item): string => $item->kind, $platform->unresolved));

            $json = (new JsonReportRenderer())->render(new AdvancedPlatformReport($directory, $source, $platform));
            $report = json_decode($json, flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
            self::assertTrue((new Validator())->validate($report, $schema)->isValid());
            $v3 = new PlatformReport($directory, $source, $platform);
            $this->expectException(\LogicException::class);
            $v3->toArray();
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testDynamicPhpServiceClassAndOptionsDoNotInheritPositiveRegistrationClaims(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.php', <<<'PHP'
<?php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure();
    $services->set(Fixture\DynamicSubscriber::class, dynamic_class())
        ->tag('kernel.event_subscriber')
        ->autowire(dynamic_boolean())
        ->autoconfigure(dynamic_boolean());
    $services->set(Fixture\ImplicitService::class);
    $services->set('fixture.unpack', ...service_arguments());
};
PHP);
        file_put_contents($directory . '/DynamicSubscriber.php', <<<'PHP'
<?php
namespace Fixture;
final class DynamicSubscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return []; }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $services = array_column($platform->services, null, 'id');
            self::assertNull($services['Fixture\\DynamicSubscriber']['class']);
            self::assertNull($services['Fixture\\DynamicSubscriber']['autowire']);
            self::assertNull($services['Fixture\\DynamicSubscriber']['autoconfigure']);
            self::assertSame([], $services['Fixture\\DynamicSubscriber']['registration_fact_ids']);
            self::assertSame('Fixture\\ImplicitService', $services['Fixture\\ImplicitService']['class']);
            self::assertSame(true, $services['Fixture\\ImplicitService']['autowire']);
            self::assertSame(true, $services['Fixture\\ImplicitService']['autoconfigure']);
            self::assertArrayNotHasKey('fixture.unpack', $services);
            self::assertFalse($platform->subscribers[0]['registered']);
            self::assertSame([], $platform->subscribers[0]['registration_declarations']);
            self::assertNotEmpty($platform->unresolved);
            self::assertContains('DYNAMIC_PHP_SERVICE_CLASS', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            self::assertContains('DYNAMIC_PHP_SERVICE_OPTION', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            self::assertContains('DYNAMIC_PHP_SERVICE_ID', array_map(static fn ($item): string => $item->kind, $platform->unresolved));

            $report = new AdvancedPlatformReport($directory, $source, $platform);
            self::assertSame('PARTIAL', $report->toArray()['analysis']['status']);
            $json = (new JsonReportRenderer())->render($report);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
            self::assertTrue((new Validator())->validate(json_decode($json, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testYamlDynamicServiceClassAndOptionsDoNotFallBackToDefaultsOrFqcnId(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.yaml', <<<'YAML'
services:
  _defaults:
    autowire: true
    autoconfigure: true
  Fixture\DynamicSubscriber:
    class: '%env(SERVICE_CLASS)%'
    autowire: null
    autoconfigure: '%env(AUTOCONFIGURE)%'
    tags:
      - kernel.event_subscriber
YAML);
        file_put_contents($directory . '/DynamicSubscriber.php', <<<'PHP'
<?php
namespace Fixture;
final class DynamicSubscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return []; }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            self::assertCount(1, $platform->services);
            self::assertNull($platform->services[0]['class']);
            self::assertNull($platform->services[0]['autowire']);
            self::assertNull($platform->services[0]['autoconfigure']);
            self::assertSame([], $platform->services[0]['registration_fact_ids']);
            self::assertFalse($platform->subscribers[0]['registered']);
            self::assertNotEmpty($platform->unresolved);
            self::assertContains('DYNAMIC_YAML_SERVICE_CLASS', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            self::assertContains('DYNAMIC_YAML_SERVICE_OPTION', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            $report = new AdvancedPlatformReport($directory, $source, $platform);
            self::assertSame('PARTIAL', $report->toArray()['analysis']['status']);
            $json = (new JsonReportRenderer())->render($report);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
            self::assertTrue((new Validator())->validate(json_decode($json, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testPositionalSymfonyAttributesSafeRouteValuesAndMigrationReceivers(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/Resources/config/services.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="http://symfony.com/schema/dic/services">
  <services>
    <service id="Fixture\PositionalTaskHandler" class="Fixture\PositionalTaskHandler" abstract="true"><tag name="messenger.message_handler" handles="Fixture\PositionalTask" /></service>
    <service id="Fixture\NamedTaskHandler" class="Fixture\NamedTaskHandler"><factory class="Fixture\Factory" method="make" /><tag name="messenger.message_handler" handles="Fixture\NamedTask" /></service>
  </services>
</container>
XML);
        file_put_contents($directory . '/src/Declarations.php', <<<'PHP'
<?php
namespace Fixture;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[Route('/positional', 'fixture.positional', [], [], ['_routeScope' => ['store-api']], null, ['POST'], ['https'])]
class PositionalController {}

#[Route(path: '/named', name: 'fixture.named', methods: ['PATCH'], schemes: ['https'], defaults: ['_routeScope' => 'api'])]
class NamedController {}

#[Route(path: '/dynamic-methods', methods: route_methods())]
class DynamicMethodsController {}

#[Route(path: '/dynamic-defaults', defaults: ['_routeScope' => route_scope()])]
class DynamicDefaultsController {}

#[Route(path: '/dynamic-key', defaults: [route_default_key() => 'api'])]
class DynamicKeyController {}

#[AsMessageHandler(null, null, PositionalTask::class)]
class PositionalTaskHandler extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler
{
    public function run(): void {}
}

#[AsMessageHandler(handles: NamedTask::class)]
class NamedTaskHandler extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler
{
    public function run(): void {}
}

#[AsMessageHandler(null, null, dynamic_task_target())]
class DynamicTaskHandler extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler
{
    public function run(): void {}
}

class ReboundMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    public function getCreationTimestamp(): int { return 20260101001001; }
    public function update(\Doctrine\DBAL\Connection $connection): void
    {
        $connection = new \stdClass();
        $connection->executeStatement('DROP TABLE rebound');
    }
}

class UnpackedMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    public function getCreationTimestamp(): int { return 20260101001002; }
    public function update(\Doctrine\DBAL\Connection $connection): void
    {
        $connection->executeStatement(...sql_arguments());
        $connection->executeStatement('DROP TABLE unbound', ...sql_arguments());
    }
}

class LiteralMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    public function getCreationTimestamp(): int { return 20260101001003; }
    public function update(\Doctrine\DBAL\Connection $connection): void { $connection->executeStatement(sql: 'CREATE TABLE literal (id INT)'); }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);

            $routes = array_column($platform->routes, null, 'controller');
            self::assertSame(['POST'], $routes['Fixture\\PositionalController']['methods']);
            self::assertSame(['store-api'], $routes['Fixture\\PositionalController']['scope']);
            self::assertSame(['PATCH'], $routes['Fixture\\NamedController']['methods']);
            self::assertSame(['api'], $routes['Fixture\\NamedController']['scope']);
            self::assertSame([], $routes['Fixture\\DynamicMethodsController']['methods']);
            self::assertNull($routes['Fixture\\DynamicDefaultsController']['scope']);

            $handlers = array_column($platform->scheduledTaskHandlers, null, 'handler_class');
            self::assertSame('Fixture\\PositionalTask', $handlers['Fixture\\PositionalTaskHandler']['task_class']);
            self::assertSame('Fixture\\NamedTask', $handlers['Fixture\\NamedTaskHandler']['task_class']);
            self::assertNull($handlers['Fixture\\PositionalTaskHandler']['service_tag_fact_id']);
            self::assertNull($handlers['Fixture\\NamedTaskHandler']['service_tag_fact_id']);
            self::assertArrayNotHasKey('Fixture\\DynamicTaskHandler', $handlers);
            self::assertNotEmpty(array_values(array_filter($platform->services, static fn (array $service): bool => $service['id'] === 'Fixture\\PositionalTaskHandler'))[0]['tags']);

            $migrations = array_column($platform->migrations, null, 'class');
            self::assertSame([], $migrations['Fixture\\ReboundMigration']['operation_categories']);
            self::assertSame([], $migrations['Fixture\\UnpackedMigration']['operation_categories']);
            self::assertSame(['CREATE'], $migrations['Fixture\\LiteralMigration']['operation_categories']);

            $kinds = array_map(static fn ($item): string => $item->kind, $platform->unresolved);
            self::assertContains('DYNAMIC_ROUTE_METHODS', $kinds);
            self::assertContains('DYNAMIC_ROUTE_DEFAULTS', $kinds);
            self::assertContains('DYNAMIC_ROUTE_SCOPE', $kinds);
            self::assertContains('DYNAMIC_SCHEDULED_TASK_HANDLER', $kinds);
            self::assertContains('AMBIGUOUS_MIGRATION_CONNECTION_BINDING', $kinds);
            self::assertContains('UNSUPPORTED_MIGRATION_DATABASE_OPERATION', $kinds);
            self::assertNotEmpty($platform->unresolved);

            $report = new AdvancedPlatformReport($directory, $source, $platform);
            self::assertSame('PARTIAL', $report->toArray()['analysis']['status']);
            $json = (new JsonReportRenderer())->render($report);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
            self::assertTrue((new Validator())->validate(json_decode($json, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testClassLevelRoutesMayDeclareScopeWithoutPathAndDynamicValuesRemainVisible(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Routes.php', <<<'PHP'
<?php
namespace Fixture;
use Symfony\Component\Routing\Attribute\Route;
#[Route(defaults: ['_routeScope' => ['api']])]
class Controller
{
    #[Route('/fixture/item', 'fixture.item', methods: 'GET')]
    public function show(): void {}
    #[Route(path: route_path())]
    public function dynamic(): void {}
}
#[\Symfony\Component\Console\Attribute\AsCommand(name: 12, description: false)]
class InvalidCommand extends \Symfony\Component\Console\Command\Command
{
    protected function execute(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int { return 0; }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            self::assertCount(3, $platform->routes);
            $classRoute = array_values(array_filter($platform->routes, static fn (array $route): bool => $route['method'] === null))[0];
            self::assertNull($classRoute['path']);
            self::assertSame(['api'], $classRoute['scope']);
            $show = array_values(array_filter($platform->routes, static fn (array $route): bool => $route['method'] === 'show'))[0];
            self::assertSame('/fixture/item', $show['path']);
            self::assertSame('fixture.item', $show['name']);
            self::assertSame(['GET'], $show['methods']);
            self::assertContains('DYNAMIC_ROUTE_PATH', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            self::assertContains('DYNAMIC_COMMAND_NAME', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            $json = (new JsonReportRenderer())->render(new AdvancedPlatformReport($directory, $source, $platform));
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
            self::assertTrue((new Validator())->validate(json_decode($json, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testSharedServiceRecordLimitProducesDeterministicPartialReports(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        $serviceNodes = '';
        for ($index = 0; $index < 10001; ++$index) {
            $serviceNodes .= '<service id="fixture.service.' . $index . '" class="Fixture\\Service" />';
        }
        file_put_contents($directory . '/Resources/config/services.xml', '<container xmlns="http://symfony.com/schema/dic/services"><services>' . $serviceNodes . '</services></container>');
        try {
            $first = $this->analyze($directory, PlatformSelection::Shopware);
            $second = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertTrue($first->limitExceeded);
            self::assertSame($first->services, $second->services);
            self::assertLessThanOrEqual(10000, count($first->services));
            self::assertContains('PLATFORM_INTERMEDIATE_LIMIT', array_map(static fn ($item): string => $item->kind, $first->unresolved));
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $json = (new JsonReportRenderer())->render(new AdvancedPlatformReport($directory, $source, (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware)));
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);
            self::assertTrue((new Validator())->validate(json_decode($json, flags: JSON_THROW_ON_ERROR), $schema)->isValid());
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testYamlServiceDefinitionsNormalizeAliasesDefaultsArgumentsTagsAndDecoration(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.yaml', <<<'YAML'
services:
  _defaults:
    autowire: true
    autoconfigure: true
  Fixture\Subscriber\Subscriber:
    arguments:
      $logger: '@logger'
      $label: literal
    tags:
      - { name: kernel.event_subscriber, priority: 12 }
  fixture.alias: '@Fixture\Subscriber\Subscriber'
  fixture.decorator:
    class: Fixture\Decorator
    decorates: fixture.target
    decoration_priority: -15
YAML);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertCount(3, $result->services);
            $services = array_column($result->services, null, 'id');
            self::assertSame('ALIAS', $services['fixture.alias']['kind']);
            self::assertSame(true, $services['Fixture\\Subscriber\\Subscriber']['autowire']);
            self::assertSame('service', $services['Fixture\\Subscriber\\Subscriber']['arguments'][0]['type']);
            self::assertSame('fixture.target', $services['fixture.decorator']['decorates']);
            self::assertSame(-15, $services['fixture.decorator']['decoration_priority']);
            self::assertSame('YAML', $services['Fixture\\Subscriber\\Subscriber']['source_format']);
            self::assertNull($services['Fixture\\Subscriber\\Subscriber']['line']);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testYamlFactoriesAndAbstractServicesDoNotImplySubscriberRegistration(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.yaml', <<<'YAML'
services:
  Fixture\AbstractSubscriber:
    abstract: true
    tags: ['kernel.event_subscriber']
  Fixture\FactorySubscriber:
    class: Fixture\FactorySubscriber
    factory: ['Fixture\Factory', 'create']
    tags: ['kernel.event_subscriber']
YAML);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertCount(2, $result->services);
            self::assertSame(['SERVICE', 'FACTORY'], array_column($result->services, 'kind'));
            self::assertSame([], array_merge(...array_map(static fn (array $service): array => $service['registration_declarations'], $result->services)));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testYamlServiceImportsAnchorsAndMalformedDocumentsRemainUnresolved(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.yaml', "imports:\n  - { resource: other.yaml }\nservices:\n  foo: &shared { class: Fixture\\\\Foo }\n  bar: *shared\n");
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame([], $result->services);
            self::assertContains('UNSUPPORTED_YAML_FEATURE', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testPhpContainerConfiguratorClosureExtractsLiteralServiceDeclarationsWithoutExecution(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.php', <<<'PHP'
<?php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Fixture\Service\ExampleService as Example;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service as ref;
return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure(false);
    $services->set(Example::class)
        ->arg('$logger', ref('logger'))
        ->args(['cache' => ref('cache')])
        ->tag('kernel.event_subscriber', ['priority' => 7])
        ->decorate('fixture.inner');
    $services->alias('fixture.interface', Example::class);
};
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertCount(2, $result->services);
            $services = array_column($result->services, null, 'id');
            self::assertSame('Fixture\\Service\\ExampleService', $services['Fixture\\Service\\ExampleService']['class']);
            self::assertSame('service', $services['Fixture\\Service\\ExampleService']['arguments'][0]['type']);
            self::assertSame('cache', $services['Fixture\\Service\\ExampleService']['arguments'][1]['value']);
            self::assertSame('fixture.inner', $services['Fixture\\Service\\ExampleService']['decorates']);
            self::assertSame('ALIAS', $services['fixture.interface']['kind']);
            self::assertSame('PHP', $services['Fixture\\Service\\ExampleService']['source_format']);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testDynamicPhpConfiguratorControlFlowIsNotEvaluated(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.php', <<<'PHP'
<?php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    if (getenv('FEATURE')) { $services->set('dynamic.service', 'Fixture\\Service'); }
};
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame([], $result->services);
            self::assertContains('DYNAMIC_PHP_SERVICE_CONTROL_FLOW', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testAdvancedIntegrationPointsSerializeWithEvidenceAndV4Schema(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/composer.json', '{"name":"fixture/integration","require":{"shopware/core":"^6.7"}}');
        file_put_contents($directory . '/Resources/config/services.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="http://symfony.com/schema/dic/services"><services>
  <service id="Fixture\Command" class="Fixture\Command"><tag name="console.command" command="fixture:run" /></service>
  <service id="Fixture\Task" class="Fixture\Task"><tag name="shopware.scheduled.task" /></service>
  <service id="Fixture\Definition" class="Fixture\Definition"><tag name="shopware.entity.definition" /></service>
  <service id="Fixture\Extension" class="Fixture\Extension"><tag name="shopware.entity.extension" /></service>
</services></container>
XML);
        file_put_contents($directory . '/Resources/config/routes.xml', <<<'XML'
<?xml version="1.0"?>
<routes xmlns="http://symfony.com/schema/routing">
  <import resource="../Controller/*.php" type="attribute" />
  <route id="fixture.xml" path="/fixture" methods="GET,POST"><default key="_controller">Fixture\Controller::show</default><default key="_routeScope">store-api</default></route>
</routes>
XML);
        file_put_contents($directory . '/Integration.php', <<<'PHP'
<?php
namespace Fixture;

#[\Symfony\Component\Routing\Attribute\Route('/base', name: 'fixture.base')]
class Controller
{
    #[\Symfony\Component\Routing\Attribute\Route('/item', name: 'fixture.item', methods: ['GET'], defaults: ['_routeScope' => ['store-api']])]
    public function show(): void {}
}

#[\Symfony\Component\Console\Attribute\AsCommand(name: 'fixture:run', description: 'Run fixture')]
class Command extends \Symfony\Component\Console\Command\Command { protected function execute(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int { return 0; } }

class Task extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask
{
    public static function getTaskName(): string { return 'fixture.task'; }
    public static function getDefaultInterval(): int { return 300; }
}

#[\Symfony\Component\Messenger\Attribute\AsMessageHandler(handles: Task::class)]
class TaskHandler extends \Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler { public function run(): void {} }

class Migration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    public function getCreationTimestamp(): int { return 20260101000000; }
    public function update(\Doctrine\DBAL\Connection $connection): void { $connection->executeStatement('CREATE TABLE fixture (id INT)'); $callback = static function () use ($connection): void { $connection->executeStatement('DROP TABLE fixture'); }; $callable = $connection->executeStatement(...); }
    public function updateDestructive(\Doctrine\DBAL\Connection $connection): void {}
}

class UnrelatedConnectionMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    private object $connection;
    public function getCreationTimestamp(): int { return 20260101000001; }
    public function update(): void { $this->connection->executeStatement('DROP TABLE unrelated'); }
    public function updateDestructive(): void {}
}

class PropertyConnectionMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    private \Doctrine\DBAL\Connection $connection;
    public function getCreationTimestamp(): int { return 20260101000002; }
    public function update(): void { $this->connection->insert('fixture_table', []); }
    public function updateDestructive(): void {}
}

class DynamicSqlMigration extends \Shopware\Core\Framework\Migration\MigrationStep
{
    public function getCreationTimestamp(): int { return 20260101000003; }
    public function update(\Doctrine\DBAL\Connection $connection): void { $sql = 'CREATE TABLE dynamic'; $connection->executeStatement($sql); }
    public function updateDestructive(): void {}
}

class Definition extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public function getEntityName(): string { return 'fixture_entity'; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection { return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField('name', 'name')]); }
}

class Extension extends \Shopware\Core\Framework\DataAbstractionLayer\EntityExtension
{
    public function getDefinitionClass(): string { return Definition::class; }
    public function extendFields(\Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection $collection): void { $collection->add(new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField('fixture_storage', 'fixtureProperty')); }
}

class Plugin extends \Shopware\Core\Framework\Plugin
{
    public function install(\Shopware\Core\Framework\Plugin\Context\InstallContext $context): void { $this->activate($context); }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $json = (new JsonReportRenderer())->render(new AdvancedPlatformReport($directory, $source, $platform));
            $report = json_decode($json, flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);

            self::assertTrue((new Validator())->validate($report, $schema)->isValid());
            self::assertCount(3, $platform->routes);
            self::assertCount(1, $platform->routeImports);
            self::assertCount(1, $platform->commands);
            self::assertSame('fixture.task', $platform->scheduledTasks[0]['technical_name']);
            self::assertContains('Fixture\\TaskHandler', $platform->scheduledTasks[0]['handler_classes']);
            self::assertSame('run', $platform->scheduledTaskHandlers[0]['method']);
            $migration = array_values(array_filter($platform->migrations, static fn (array $record): bool => str_ends_with($record['class'], '\\Migration')))[0];
            $unrelatedMigration = array_values(array_filter($platform->migrations, static fn (array $record): bool => str_ends_with($record['class'], '\\UnrelatedConnectionMigration')))[0];
            $propertyMigration = array_values(array_filter($platform->migrations, static fn (array $record): bool => str_ends_with($record['class'], '\\PropertyConnectionMigration')))[0];
            $dynamicMigration = array_values(array_filter($platform->migrations, static fn (array $record): bool => str_ends_with($record['class'], '\\DynamicSqlMigration')))[0];
            self::assertSame(['CREATE'], $migration['operation_categories']);
            self::assertSame([], $unrelatedMigration['operation_categories']);
            self::assertSame(['INSERT'], $propertyMigration['operation_categories']);
            self::assertSame([], $dynamicMigration['operation_categories']);
            self::assertContains('UNSUPPORTED_MIGRATION_DATABASE_OPERATION', array_map(static fn ($item): string => $item->kind, $platform->unresolved));
            self::assertSame('fixture_entity', $platform->dal[0]['entity_name']);
            $definitionRecord = array_values(array_filter($platform->dal, static fn (array $record): bool => $record['kind'] === 'ENTITY_DEFINITION'))[0];
            $extensionRecord = array_values(array_filter($platform->dal, static fn (array $record): bool => $record['kind'] === 'ENTITY_EXTENSION'))[0];
            self::assertSame('StringField', $definitionRecord['fields'][0]['type']);
            self::assertSame('fixture_storage', $extensionRecord['fields'][0]['storage_name']);
            self::assertSame('fixtureProperty', $extensionRecord['fields'][0]['property_name']);
            self::assertNotContains('DROP', $platform->migrations[0]['operation_categories'], 'A call inside an unrelated nested closure is not an executed migration operation.');
            self::assertContains('install', array_column($platform->lifecycle, 'method'));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testDalConstructorsUseVerifiedFieldSpecificArgumentPositionsAndLocalEntityConstants(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/fields.php', <<<'PHP'
<?php
namespace Fixture\Dal;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FloatField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;

final class FieldDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'fixture_fields';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            new IdField('id', 'id'),
            new StringField(storageName: 'label_column', propertyName: 'label'),
            new IntField('count_column', 'count'),
            new FloatField('price_column', 'price'),
            new BoolField('active_column', 'active'),
            new DateField('date_column', 'date'),
            new DateTimeField('updated_column', 'updatedAt'),
            new JsonField('metadata_column', 'metadata'),
            new FkField('parent_id', 'parentId', ParentDefinition::class),
            new ManyToOneAssociationField('parent', 'parent_id', ParentDefinition::class),
            new OneToManyAssociationField('children', ChildDefinition::class, 'parent_id', 'id'),
            new ManyToManyAssociationField('tags', TagDefinition::class, MappingDefinition::class, 'entity_id', 'tag_id'),
            new ManyToOneAssociationField(storageName: 'owner_id', propertyName: 'owner', referenceClass: OwnerDefinition::class),
            new ManyToManyAssociationField(
                propertyName: 'namedTags',
                toManyDefinitionClass: TagDefinition::class,
                mappingDefinition: MappingDefinition::class,
                mappingLocalColumn: 'entity_id',
                mappingReferenceColumn: 'tag_id',
            ),
        ]);
    }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $report = json_decode((new JsonReportRenderer())->render(new AdvancedPlatformReport($directory, $source, $platform)), flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v4.schema.json'), flags: JSON_THROW_ON_ERROR);

            self::assertTrue((new Validator())->validate($report, $schema)->isValid());
            $definition = array_values(array_filter($platform->dal, static fn (array $record): bool => $record['kind'] === 'ENTITY_DEFINITION'))[0];
            self::assertSame('fixture_fields', $definition['entity_name']);
            $fields = array_column($definition['fields'], null, 'property_name');
            self::assertCount(14, $fields);
            self::assertSame(['storage_name' => 'parent_id', 'property_name' => 'parentId', 'type' => 'FkField'], array_intersect_key($fields['parentId'], array_fill_keys(['storage_name', 'property_name', 'type'], true)));
            self::assertSame(['storage_name' => 'parent_id', 'property_name' => 'parent', 'type' => 'ManyToOneAssociationField'], array_intersect_key($fields['parent'], array_fill_keys(['storage_name', 'property_name', 'type'], true)));
            self::assertSame(['storage_name' => null, 'property_name' => 'children', 'type' => 'OneToManyAssociationField'], array_intersect_key($fields['children'], array_fill_keys(['storage_name', 'property_name', 'type'], true)));
            self::assertSame(['storage_name' => null, 'property_name' => 'tags', 'type' => 'ManyToManyAssociationField'], array_intersect_key($fields['tags'], array_fill_keys(['storage_name', 'property_name', 'type'], true)));
            self::assertSame('label_column', $fields['label']['storage_name']);
            self::assertSame('label', $fields['label']['property_name']);
            self::assertSame('owner_id', $fields['owner']['storage_name'], 'Named arguments are mapped by constructor parameter name.');

            $factById = array_column($platform->facts, null, 'id');
            foreach ($definition['fields'] as $field) {
                self::assertArrayHasKey($field['fact_id'], $factById);
                self::assertSame($field['property_name'], $factById[$field['fact_id']]->details['property_name']);
                self::assertSame($field['storage_name'], $factById[$field['fact_id']]->details['storage_name']);
            }
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testInvalidDalPropertyArgumentsAreUnresolvedWhileKnownFieldsRemainAndStorageIsNotInvented(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/fields.php', <<<'PHP'
<?php
namespace Fixture\Dal;
class InvalidFields extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public function getEntityName(): string { return 'fixture_invalid_fields'; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection
    {
        return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField('stable_storage', 'stableProperty'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField(storageName: 'dynamic_storage', propertyName: $dynamicProperty),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField(storageName: 'missing_property'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField(storageName: 'duplicate_one', propertyName: 'duplicateProperty', storageName: 'duplicate_two'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField(storageName: 'duplicate_property', propertyName: 'firstProperty', propertyName: 'secondProperty'),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField(...$dynamicArguments),
            new \Shopware\Core\Framework\DataAbstractionLayer\Field\StringField($dynamicStorage, 'knownProperty'),
        ]);
    }
}
PHP);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $definition = array_values(array_filter($platform->dal, static fn (array $record): bool => $record['kind'] === 'ENTITY_DEFINITION'))[0];
            self::assertSame(['stableProperty', 'duplicateProperty', 'knownProperty'], array_column($definition['fields'], 'property_name'));
            self::assertSame('stable_storage', $definition['fields'][0]['storage_name']);
            self::assertNull($definition['fields'][1]['storage_name']);
            self::assertGreaterThanOrEqual(5, count(array_filter($platform->unresolved, static fn ($item): bool => $item->kind === 'DYNAMIC_DAL_FIELD')));
            foreach ($platform->unresolved as $reference) {
                if ($reference->kind === 'DYNAMIC_DAL_FIELD') {
                    self::assertGreaterThanOrEqual(1, $reference->line);
                }
            }
            self::assertSame('PARTIAL', (new AdvancedPlatformReport($directory, $source, $platform))->toArray()['analysis']['status']);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testPlatformIntegrityValidatorRejectsSchemaInvalidDalPropertyName(): void
    {
        $valid = $this->analyze(dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticIntegration', PlatformSelection::Shopware);
        $dal = $valid->dal;
        $recordIndex = array_search('ENTITY_DEFINITION', array_column($dal, 'kind'), true);
        self::assertIsInt($recordIndex);
        $dal[$recordIndex]['fields'][0]['property_name'] = null;
        $invalid = new \ExtensionLens\Platform\Shopware\PlatformAnalysisResult(
            $valid->selection,
            $valid->detection,
            $valid->metadata,
            $valid->services,
            $valid->subscribers,
            $valid->configuration,
            $valid->systemConfigAccesses,
            $valid->configurationFiles,
            $valid->facts,
            $valid->evidence,
            $valid->unresolved,
            $valid->limitExceeded,
            $valid->routes,
            $valid->routeImports,
            $valid->scheduledTaskHandlers,
            $valid->commands,
            $valid->scheduledTasks,
            $valid->migrations,
            $dal,
            $valid->lifecycle,
        );

        $this->expectException(\LogicException::class);
        (new \ExtensionLens\Platform\Shopware\PlatformAnalysisIntegrityValidator())->validate($invalid);
    }

    public function testExternalDalEntityConstantRemainsUnresolvedWithoutInventedRelationship(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/extension.php', <<<'PHP'
<?php
namespace Fixture\Dal;
final class ExternalEntityExtension extends \Shopware\Core\Framework\DataAbstractionLayer\EntityExtension
{
    public function getEntityName(): string
    {
        return \Shopware\Core\System\Tag\TagDefinition::ENTITY_NAME;
    }

    public function extendFields(\Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection $collection): void {}
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            $extension = array_values(array_filter($result->dal, static fn (array $record): bool => $record['kind'] === 'ENTITY_EXTENSION'))[0];
            self::assertNull($extension['entity_name']);
            self::assertNull($extension['related_definition_class']);
            self::assertContains('DYNAMIC_DAL_ENTITY_NAME', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testDalEntityConstantsUseCaseSensitiveNamesForDeclarationsAndReferences(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/entity-names.php', <<<'PHP'
<?php
namespace Fixture\Dal;

final class ExactEntityDefinition extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public const ENTITY_NAME = 'exact_entity';
    public function getEntityName(): string { return self::ENTITY_NAME; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection { return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([]); }
}

final class DifferentlyCasedDeclarationDefinition extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public const entity_name = 'must_not_resolve';
    public function getEntityName(): string { return self::ENTITY_NAME; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection { return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([]); }
}

final class DifferentlyCasedReferenceDefinition extends \Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition
{
    public const ENTITY_NAME = 'must_not_resolve';
    public function getEntityName(): string { return self::entity_name; }
    protected function defineFields(): \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection { return new \Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection([]); }
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            $definitions = array_values(array_filter($result->dal, static fn (array $record): bool => $record['kind'] === 'ENTITY_DEFINITION'));
            $entityNames = array_column($definitions, 'entity_name', 'class');

            self::assertSame('exact_entity', $entityNames['Fixture\\Dal\\ExactEntityDefinition']);
            self::assertNull($entityNames['Fixture\\Dal\\DifferentlyCasedDeclarationDefinition']);
            self::assertNull($entityNames['Fixture\\Dal\\DifferentlyCasedReferenceDefinition']);
            self::assertSame(2, count(array_filter($result->unresolved, static fn ($item): bool => $item->kind === 'DYNAMIC_DAL_ENTITY_NAME')));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testCommittedSyntheticIntegrationFixtureCoversAllStaticFamilies(): void
    {
        $fixture = dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticIntegration';
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($fixture);
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);

        self::assertNotEmpty($platform->routes);
        self::assertNotEmpty($platform->routeImports);
        self::assertNotEmpty($platform->commands);
        self::assertNotEmpty($platform->scheduledTasks);
        self::assertNotEmpty($platform->migrations);
        self::assertNotEmpty($platform->dal);
        self::assertNotEmpty($platform->lifecycle);
        self::assertSame(count($platform->facts), count($platform->evidence));
    }

    public function testRootRelativeConfigurationAndChildNameAreReadWithoutReportingDefaultValue(): void
    {
        foreach (['Resources/config/config.xml', 'src/Resources/config/config.xml'] as $relativePath) {
            $directory = $this->temporaryDirectory();
            mkdir(dirname($directory . '/' . $relativePath), 0777, true);
            file_put_contents($directory . '/' . $relativePath, '<config><card><input-field type="password"><name>secretToken</name><defaultValue>do-not-report</defaultValue><label lang="en-GB">Token</label></input-field></card></config>');
            try {
                $result = $this->analyze($directory, PlatformSelection::Shopware);
                self::assertCount(1, $result->configuration);
                self::assertSame('secretToken', $result->configuration[0]['name']);
                self::assertSame('password', $result->configuration[0]['type']);
                self::assertTrue($result->configuration[0]['has_default']);
                self::assertArrayNotHasKey('default_value', $result->configuration[0]);
                self::assertNotContains('do-not-report', array_map(static fn ($fact): string => $fact->name, $result->facts));
            } finally {
                $this->removeTree($directory);
            }
        }
    }

    public function testServiceStructureAliasesFactoriesFqcnIdsAndAutoconfigureAreDistinguished(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/Resources/config/services.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="http://symfony.com/schema/dic/services" xmlns:x="urn:foreign">
  <services>
    <defaults autoconfigure="true" />
    <service id="Fixture\Subscriber\AutomaticSubscriber" />
    <service id="fixture.subscriber.alias" alias="Fixture\Subscriber\AutomaticSubscriber" />
    <service id="fixture.factory"><factory class="Fixture\Factory" method="create" /></service>
    <service id="fixture.service_factory"><factory service="fixture.creator" method="create" /></service>
    <service id="fixture.abstract" class="Fixture\Subscriber\AutomaticSubscriber" abstract="true"><tag name="kernel.event_subscriber" /></service>
    <service id="fixture.reference" class="Fixture\Reference"><argument type="service" id="%dynamic_target%" /></service>
    <service id="%dynamic_id%" class="Fixture\Dynamic" />
    <x:service id="fixture.foreign" class="Fixture\Subscriber\AutomaticSubscriber" />
    <decorator><service id="Fixture\Subscriber\FakeSubscriber" /></decorator>
  </services>
  <outside><service id="Fixture\Subscriber\OutsideSubscriber" class="Fixture\Subscriber\OutsideSubscriber" /></outside>
</container>
XML);
        file_put_contents($directory . '/src.php', '<?php');
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/AutomaticSubscriber.php', <<<'PHP'
<?php
namespace Fixture\Subscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface as Contract;
final class AutomaticSubscriber implements Contract
{
    public static function getSubscribedEvents(): array { return ['fixture.event' => 'handle']; }
    public function handle(object $event): void {}
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertCount(6, $result->services);
            self::assertSame('Fixture\\Subscriber\\AutomaticSubscriber', $result->services[0]['class']);
            self::assertSame('ALIAS', array_values(array_filter($result->services, static fn (array $service): bool => $service['id'] === 'fixture.subscriber.alias'))[0]['kind']);
            self::assertSame('FACTORY', array_values(array_filter($result->services, static fn (array $service): bool => $service['id'] === 'fixture.factory'))[0]['kind']);
            self::assertSame('static:Fixture\\Factory::create', array_values(array_filter($result->services, static fn (array $service): bool => $service['id'] === 'fixture.factory'))[0]['factory']);
            self::assertSame('service:fixture.creator::create', array_values(array_filter($result->services, static fn (array $service): bool => $service['id'] === 'fixture.service_factory'))[0]['factory']);
            self::assertSame(1, count($result->subscribers[0]['registration_declarations']), 'Factories and abstract services do not establish subscriber registration.');
            self::assertCount(1, $result->subscribers);
            self::assertTrue($result->subscribers[0]['registered']);
            self::assertSame('AUTOCONFIGURATION', $result->subscribers[0]['registration_declarations'][0]['kind']);
            self::assertContains('UNSUPPORTED_SERVICE_FACTORY', array_map(static fn ($item): string => $item->kind, $result->unresolved));
            self::assertContains('FOREIGN_NAMESPACE_SERVICE_DECLARATION', array_map(static fn ($item): string => $item->kind, $result->unresolved));
            self::assertContains('DYNAMIC_SERVICE_ID', array_map(static fn ($item): string => $item->kind, $result->unresolved));
            self::assertContains('INVALID_XML_SERVICE_REFERENCE', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testConditionalSubscriptionsRemainUnresolved(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Subscriber.php', <<<'PHP'
<?php
namespace Fixture;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
final class Subscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        if (PHP_VERSION_ID > 0) { return ['conditional.event' => 'one']; }
        return [ExternalEvents::EVENT => 'two'];
    }
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame([], $result->subscribers[0]['subscriptions']);
            $kinds = array_map(static fn ($item): string => $item->kind, $result->unresolved);
            self::assertContains('CONDITIONAL_SUBSCRIBED_EVENTS', $kinds);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testResolvableClassConstantNamesAndExternalClassConstantsAreSeparated(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Subscriber.php', <<<'PHP'
<?php
namespace Fixture;
final class KnownEvent {}
final class Subscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KnownEvent::class => 'handle', ExternalEvents::EVENT_NAME => 'handleExternal'];
    }
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertCount(1, $result->subscribers[0]['subscriptions']);
            self::assertSame('Fixture\\KnownEvent', $result->subscribers[0]['subscriptions'][0]['event']);
            self::assertContains('DYNAMIC_SUBSCRIBED_EVENT', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testOnlyTypedPropertiesAndPromotedPropertiesInTheirDeclaringClassAreSystemConfigAccesses(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Access.php', <<<'PHP'
<?php
namespace Fixture;
use Shopware\Core\System\SystemConfig\SystemConfigService as Config;
final class Promoted
{
    public function __construct(private readonly Config $config) {}
    public function read(): mixed { return $this->config->get('promoted.key'); }
}
final class Property
{
    private Config $config;
    public function read(): mixed { return $this->config->get('property.key'); }
}
final class LocalOnly
{
    public function read(Config $config): mixed { return $config->get('must.not.appear'); }
}
final class SameNameDifferentScope
{
    private string $config;
    public function read(): mixed { $config = new \stdClass(); return $config->get('also.not.appear'); }
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame(['promoted.key', 'property.key'], array_column($result->systemConfigAccesses, 'key'));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testSystemConfigDomainMatchingIsCaseInsensitiveAndNamedArgumentsResolveCorrectly(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Access.php', <<<'PHP'
<?php
namespace Fixture;
use Shopware\Core\System\SystemConfig\SystemConfigService;
final class Access
{
    public function __construct(private SystemConfigService $config) {}
    public function read(): void
    {
        $this->config->GETDOMAIN('domain.key');
        $this->config->GETDOMAIN('positional.domain', 'sales-channel');
        $this->config->getDomain(domain: 'named.domain');
        $this->config->get(key: 'named.key');
        $this->config->get(...['unresolved.key']);
    }
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame(['domain.key', 'positional.domain', 'named.domain', 'named.key'], array_column($result->systemConfigAccesses, 'key'));
            self::assertContains('DYNAMIC_SYSTEM_CONFIG_KEY', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testMalformedSubscriberHandlerShapesAreUnresolvedAndNotReportedAsSubscriptions(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Subscriber.php', <<<'PHP'
<?php
namespace Fixture;
final class Subscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['malformed.one' => ['onOne', 'not-a-priority'], 'malformed.two' => ['onTwo', 'onAlso']];
    }
}
PHP);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertSame([], $result->subscribers[0]['subscriptions']);
            self::assertContains('DYNAMIC_SUBSCRIBED_HANDLER', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testNotAnalyzedSourceNeverReportsDefinitivePlatformAbsence(): void
    {
        $directory = $this->temporaryDirectory();
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            self::assertSame('NOT_ANALYZED', $source->status->value);
            $result = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
            self::assertSame('INCOMPLETE', $result->detection['status']);
            self::assertFalse($result->detection['coverage_complete']);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testPlatformOutputLimitsAreDeterministicAndMakeReportPartial(): void
    {
        $limits = new ScanLimits(maxFacts: 2, maxUnresolved: 1);
        $source = (new SourceAnalysisService(new SourceScanner($limits), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->fixture);
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
        $report = (new PlatformReport($this->fixture, $source, $platform))->toArray();
        $again = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
        self::assertTrue($platform->limitExceeded);
        self::assertSame('PARTIAL', $report['analysis']['status']);
        self::assertLessThanOrEqual(2, count($report['facts']));
        self::assertSame(1, $report['coverage']['platform_limit_issues']);
        self::assertSame(array_map(static fn ($fact): string => $fact->id, $platform->facts), array_map(static fn ($fact): string => $fact->id, $again->facts));
        self::assertTrue((new Validator())->validate(json_decode(json_encode($report), flags: JSON_THROW_ON_ERROR), json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v3.schema.json'), flags: JSON_THROW_ON_ERROR))->isValid());
    }

    public function testComposerEvidenceUsesStructuralKeyLocationsWhenNamesRepeat(): void
    {
        $directory = $this->temporaryDirectory();
        $composer = <<<'JSON'
{
  "name":
    "fixture/first-name",
  "name":
    "fixture/root-name",
  "extra": {"nested": {"name": "fixture/nested-name"}, "shopware-plugin-class": "Fixture\\Plugin"},
  "require": {"name": "1.0", "shopware/core": "~6.7.0"}
}
JSON;
        file_put_contents($directory . '/composer.json', $composer);
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            $nameFact = array_values(array_filter($result->facts, static fn ($fact): bool => $fact->kind === 'COMPOSER_PACKAGE_NAME'))[0];
            $dependencyFact = array_values(array_filter($result->facts, static fn ($fact): bool => $fact->kind === 'COMPOSER_DEPENDENCY' && str_starts_with($fact->name, 'name ')))[0];
            $evidence = array_column($result->evidence, null, 'id');
            self::assertSame('fixture/root-name', $nameFact->name);
            self::assertSame(4, $evidence[$nameFact->evidenceId]->startLine);
            self::assertSame(5, $evidence[$nameFact->evidenceId]->endLine);
            self::assertSame(7, $evidence[$dependencyFact->evidenceId]->startLine);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testIncompleteSourceCoverageDoesNotReportPlatformAbsence(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/a.php', '<?php class Plain {}');
        file_put_contents($directory . '/composer.json', '{"name":"fixture/plain","type":"library"}');
        try {
            $source = (new SourceAnalysisService(new SourceScanner(new ScanLimits(maxIndexedFiles: 1)), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            self::assertSame('PARTIAL', $source->status->value);
            $result = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
            self::assertSame('INCOMPLETE', $result->detection['status']);
            self::assertFalse($result->detection['coverage_complete']);
        } finally {
            $this->removeTree($directory);
        }
    }

    public function testUtf16DtdIsRejectedBeforeExternalEntityResolution(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        $xml = '<!DOCTYPE config [<!ENTITY x SYSTEM "extensionlens-external://remote/secret">]><config>&x;</config>';
        file_put_contents($directory . '/Resources/config/config.xml', "\xFF\xFE" . iconv('UTF-8', 'UTF-16LE', $xml));
        self::assertTrue(stream_wrapper_register('extensionlens-external', CountingExternalXmlWrapper::class));
        CountingExternalXmlWrapper::$openCalls = 0;
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            self::assertContains('XML_DTD_OR_ENTITY_REJECTED', array_map(static fn ($item): string => $item->kind, $result->unresolved));
            self::assertSame(0, CountingExternalXmlWrapper::$openCalls);
        } finally {
            stream_wrapper_unregister('extensionlens-external');
            $this->removeTree($directory);
        }
    }

    public function testUnrelatedSubscriberLikeInterfaceDoesNotProduceShopwareSubscriber(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/src', 0777, true);
        file_put_contents($directory . '/src/Plain.php', <<<'PHP'
<?php
namespace Fixture;
interface EventSubscriberInterface {}
final class PlainSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return ['fake.event' => 'handle']; }
}
PHP);
        try {
            $result = $this->analyze($directory);
            self::assertSame('ABSENT', $result->detection['status']);
            self::assertSame([], $result->subscribers);
        } finally {
            $this->removeTree($directory);
        }
    }

    private function analyze(string $directory, PlatformSelection $selection = PlatformSelection::Auto): \ExtensionLens\Platform\Shopware\PlatformAnalysisResult
    {
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
        return (new ShopwareAnalyzer())->analyze($source, $selection);
    }

    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/extension-lens-platform-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($directory));
        return $directory;
    }

    private function removeTree(string $directory): void
    {
        if (!is_dir($directory)) {
            @unlink($directory);
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directory);
    }
}
