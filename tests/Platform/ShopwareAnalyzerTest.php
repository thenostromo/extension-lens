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
use ExtensionLens\Source\SourceScanner;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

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
        self::assertSame('~6.6.0', $result->metadata['compatibility']['shopware/core']);
        self::assertCount(2, $result->services);
        $decorator = array_values(array_filter($result->services, static fn (array $service): bool => $service['decorates'] !== null))[0];
        self::assertSame('Shopware\\Core\\Checkout\\Cart\\Processor', $decorator['decorates']);
        self::assertSame(40, $decorator['decoration_priority']);
        self::assertCount(1, $result->subscribers);
        self::assertTrue($result->subscribers[0]['registered']);
        $subscriptions = $result->subscribers[0]['subscriptions'];
        self::assertSame('Shopware\\Core\\Checkout\\Cart\\Event\\CartLoadedEvent', $subscriptions[0]['event']);
        self::assertSame(17, $subscriptions[1]['priority']);
        self::assertSame('synthetic.promotion.extra', $subscriptions[2]['event']);
        self::assertContains('DYNAMIC_SUBSCRIBED_EVENT', array_map(static fn ($reference): string => $reference->kind, $result->unresolved));
        self::assertCount(1, $result->configuration);
        self::assertSame('promotionEnabled', $result->configuration[0]['name']);
        self::assertTrue($result->configuration[0]['has_default']);
        self::assertSame('SyntheticPromotion.config.promotionEnabled', $result->systemConfigAccesses[0]['key']);
        self::assertNotEmpty($result->unresolved, 'The dynamic config key is reported unresolved.');
        self::assertContains(['path' => 'Resources/config/services.yaml', 'type' => 'YAML', 'status' => 'UNSUPPORTED_DECLARATIONS'], $result->configurationFiles);
        self::assertContains(['path' => 'Resources/config/services.php', 'type' => 'PHP', 'status' => 'UNSUPPORTED_STATIC_CONSTRUCTION'], $result->configurationFiles);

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

    public function testPlatformReportValidatesAgainstVersionThreeSchema(): void
    {
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->fixture);
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $report = json_decode((new JsonReportRenderer())->render(new PlatformReport($this->fixture, $source, $platform)), flags: JSON_THROW_ON_ERROR);
        $schema = json_decode(file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/report-v3.schema.json'), flags: JSON_THROW_ON_ERROR);

        self::assertSame('3.0.0', $report->schema_version);
        self::assertTrue((new Validator())->validate($report, $schema)->isValid());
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
}
