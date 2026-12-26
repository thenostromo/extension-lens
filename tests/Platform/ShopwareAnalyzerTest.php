<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Platform;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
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
        self::assertCount(2, $result->services);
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
        self::assertContains(['path' => 'src/Resources/config/services.yaml', 'type' => 'YAML', 'status' => 'UNSUPPORTED_DECLARATIONS'], $result->configurationFiles);
        self::assertContains(['path' => 'src/Resources/config/services.php', 'type' => 'PHP', 'status' => 'UNSUPPORTED_STATIC_CONSTRUCTION'], $result->configurationFiles);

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
        file_put_contents($directory . '/composer.json', '{ invalid');
        self::assertTrue(stream_wrapper_register('extensionlens-external', CountingExternalXmlWrapper::class));
        CountingExternalXmlWrapper::$openCalls = 0;
        file_put_contents($directory . '/Resources/config/services.xml', '<services><service>');
        file_put_contents($directory . '/Resources/config/config.xml', '<!DOCTYPE config [<!ENTITY x SYSTEM "extensionlens-external://remote/secret">]><config>&x;</config>');
        try {
            $result = $this->analyze($directory, PlatformSelection::Shopware);
            $kinds = array_map(static fn ($reference): string => $reference->kind, $result->unresolved);
            self::assertContains('INVALID_COMPOSER_JSON', $kinds);
            self::assertContains('MALFORMED_XML', $kinds);
            self::assertContains('XML_DTD_OR_ENTITY_REJECTED', $kinds);
            self::assertSame([], $result->services);
            self::assertSame(0, CountingExternalXmlWrapper::$openCalls);
        } finally {
            stream_wrapper_unregister('extensionlens-external');
            unlink($directory . '/composer.json');
            unlink($directory . '/Resources/config/services.xml');
            unlink($directory . '/Resources/config/config.xml');
            rmdir($directory . '/Resources/config');
            rmdir($directory . '/Resources');
            rmdir($directory);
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
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $report = json_decode((new JsonReportRenderer())->render(new PlatformReport($this->fixture, $source, $platform)), flags: JSON_THROW_ON_ERROR);
        $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v3.schema.json'), flags: JSON_THROW_ON_ERROR);

        self::assertSame('3.0.0', $report->schema_version);
        self::assertTrue((new Validator())->validate($report, $schema)->isValid());
    }

    public function testFullReportSerializationWithAliasesAndFactoriesMatchesVersionThreeSchema(): void
    {
        $directory = $this->temporaryDirectory();
        mkdir($directory . '/Resources/config', 0777, true);
        file_put_contents($directory . '/composer.json', '{"name":"fixture/contracts","require":{"shopware/core":"^6.7"}}');
        file_put_contents($directory . '/Resources/config/services.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="http://symfony.com/schema/dic/services">
  <services>
    <service id="fixture.alias" alias="fixture.target" />
    <service id="fixture.factory"><factory class="Fixture\\Factory" method="build" /></service>
    <service id="fixture.factory.service"><factory service="fixture.creator" method="build" /></service>
  </services>
</container>
XML);
        try {
            $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($directory);
            $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Shopware);
            $json = (new JsonReportRenderer())->render(new PlatformReport($directory, $source, $platform));
            $report = json_decode($json, flags: JSON_THROW_ON_ERROR);
            $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v3.schema.json'), flags: JSON_THROW_ON_ERROR);

            self::assertTrue((new Validator())->validate($report, $schema)->isValid());
            self::assertSame(['ALIAS', 'FACTORY', 'FACTORY'], array_column($report->platform->services, 'kind'));
            self::assertFalse(property_exists($report->platform->services[0], 'abstract'));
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
            self::assertCount(3, $result->services);
            foreach ($result->services as $service) {
                self::assertSame('FACTORY', $service['kind']);
                self::assertNull($service['factory']);
            }
            self::assertContains('UNSUPPORTED_SERVICE_FACTORY', array_map(static fn ($item): string => $item->kind, $result->unresolved));
        } finally {
            $this->removeTree($directory);
        }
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
