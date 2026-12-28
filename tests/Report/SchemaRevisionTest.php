<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Report;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Application\ApplicationFactory;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Platform\PlatformSelection;
use ExtensionLens\Platform\Shopware\ShopwareAnalyzer;
use ExtensionLens\Platform\Shopware\ShopwareSemanticInputFactory;
use ExtensionLens\Report\AdvancedPlatformReport;
use ExtensionLens\Report\SemanticReport;
use ExtensionLens\Semantic\SemanticAnalyzer;
use ExtensionLens\Source\SourceScanner;
use Opis\JsonSchema\Resolvers\SchemaResolver;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;

final class SchemaRevisionTest extends TestCase
{
    public function testScannerGeneratedCompleteV501SemanticReportValidatesConditionalBranch(): void
    {
        $tester = new ApplicationTester((new ApplicationFactory())->create());
        $target = dirname(__DIR__, 2) . '/fixtures/shopware/SyntheticComplete';
        self::assertSame(0, $tester->run([
            'command' => 'analyze', 'target' => $target, '--semantic' => 'static', '--platform' => 'shopware',
        ]));
        $report = json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR);
        self::assertSame('5.0.1', $report->schema_version);
        self::assertSame('COMPLETE', $report->analysis->status);
        self::assertSame('COMPLETE', $report->semantic->coverage->status);
        self::assertSame([], $report->unresolved);
        $schema = $this->schema('report-v5.0.1.schema.json');
        $validator = new Validator();

        self::assertTrue($validator->validate($report, $schema)->isValid());

        $invalid = json_decode(json_encode($report, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR);
        $invalid->analysis->status = 'PARTIAL';
        self::assertFalse($validator->validate($invalid, $schema)->isValid());
    }

    public function testScannerGeneratedCompleteSourceOnlyQaReportValidatesAgainstV701(): void
    {
        $target = sys_get_temp_dir() . '/extension-lens-v701-complete-' . bin2hex(random_bytes(5));
        self::assertTrue(mkdir($target));
        file_put_contents($target . '/PlainFixture.php', "<?php\ndeclare(strict_types=1);\nfinal class PlainFixture {}\n");
        try {
            $tester = new ApplicationTester((new ApplicationFactory())->create());
            self::assertSame(0, $tester->run([
                'command' => 'analyze', 'target' => $target, '--platform' => 'none', '--qa' => 'static',
            ]));
            $report = json_decode($tester->getDisplay(), flags: JSON_THROW_ON_ERROR);
            self::assertSame('7.0.1', $report->schema_version);
            self::assertSame('COMPLETE', $report->analysis->status);
            self::assertSame('COMPLETE', $report->qa->status);
            self::assertSame('COMPLETE', $report->upstream_report->analysis->status);

            $resolver = new SchemaResolver();
            foreach (['report-v4.schema.json', 'report-v5.0.1.schema.json', 'report-v6.schema.json'] as $filename) {
                $resolver->registerRaw($this->schema($filename));
            }
            $validator = new Validator();
            $validator->setResolver($resolver);
            self::assertTrue($validator->validate($report, $this->schema('report-v7.0.1.schema.json'))->isValid());
        } finally {
            @unlink($target . '/PlainFixture.php');
            @rmdir($target);
        }
    }

    public function testPatchSchemasHaveDistinctIdsAndQaUsesOnlyActiveUpstreamRevisions(): void
    {
        $v5 = $this->schema('report-v5.0.1.schema.json');
        $v7 = $this->schema('report-v7.0.1.schema.json');
        self::assertSame('5.0.1', $v5->properties->schema_version->const);
        self::assertSame('7.0.1', $v7->properties->schema_version->const);
        self::assertNotSame($this->schema('report-v5.schema.json')->{'$id'}, $v5->{'$id'});
        self::assertNotSame($this->schema('report-v7.schema.json')->{'$id'}, $v7->{'$id'});
        self::assertSame([
            'report-v4.schema.json',
            'report-v5.0.1.schema.json',
            'report-v6.schema.json',
        ], array_map(static fn (object $schema): string => $schema->{'$ref'}, $v7->properties->upstream_report->oneOf));
    }

    public function testHistoricalContractsAndSchemasRemainByteIdentical(): void
    {
        $hashes = [
            'docs/schemas/report-v1.schema.json' => 'c3afa1e2f323680545549ab542db1bc8a55413c9608cf10ac28b06e88e37abe4',
            'docs/schemas/report-v2.schema.json' => 'b630a1f07de7165341fc3cbfa10ea7cfc1e5c3222fad38520586d37f37024667',
            'docs/schemas/report-v3.schema.json' => '6c09e2dab665087ac6eb1e3c5565cbcd98e473150771c3e0d0860dff3b72167a',
            'docs/schemas/report-v4.schema.json' => '56ce3dcbdedaf02ef516553bdc6c0044cb488ba533bc74e380fd68864d7ca294',
            'docs/schemas/report-v5.schema.json' => 'a1a195234bedbc39a9bdf3ed15e687f228f60b3eb2a2a52bf9610ff0a8425ca3',
            'docs/schemas/report-v6.schema.json' => '044a4bcdeda853ba34995dfa2a25fbe2a000d4811185f1773b68a45fc040d513',
            'docs/schemas/report-v7.schema.json' => '5da701d73882121ad0389b5378016a758a3f2a3c8cf2b6d548ae44b41c30df8b',
            'docs/report-contract-v1.md' => 'a1e35c11857e6c9455946545ce3bb460249e18eec624b26437431cf9ea2261d7',
            'docs/report-contract-v2.md' => 'e8b521ca123f976b6eaadce47a3b6441d754e6c95686d2fb4fca7210b7f82943',
            'docs/report-contract-v3.md' => '600fd5b63001f8b4199cf18960208aa6a5e307e2f2a424bd84454a4083ef0d7e',
            'docs/report-contract-v4.md' => 'b44163336f79e0e9af08d47a78400250cc0ddb9ddcd03e8ac1d7589bca717433',
            'docs/report-contract-v5.md' => '7ca56e9bd2d8c9605bee9f9b058d6c7b784efc2e855b4524ffc0e9fd354084e9',
            'docs/report-contract-v6.md' => '3292843452a6f69f415676cc02d94f694946943423dfd1a9f37ff179ed14cfad',
            'docs/report-contract-v7.md' => '60da436d0d928a87ba5c566ac50738077bbaf78a8719835cd89bad1a95c7e648',
        ];
        foreach ($hashes as $relativePath => $expected) {
            self::assertSame($expected, hash_file('sha256', dirname(__DIR__, 2) . '/' . $relativePath), $relativePath . ' changed.');
        }
    }

    private function syntheticSemanticReport(): object
    {
        $root = dirname(__DIR__, 2);
        $source = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($root . '/fixtures/shopware/SyntheticIntegration');
        $platform = (new ShopwareAnalyzer())->analyze($source, PlatformSelection::Auto);
        $v4 = (new AdvancedPlatformReport('fixture', $source, $platform))->toArray();
        $input = (new ShopwareSemanticInputFactory())->create($source, $platform, $v4['analysis']['status']);
        $report = (new SemanticReport('fixture', $source, $platform, (new SemanticAnalyzer())->analyze($input)))->toArray();
        return json_decode(json_encode($report, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR);
    }

    private function schema(string $filename): object
    {
        return json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/docs/schemas/' . $filename), flags: JSON_THROW_ON_ERROR);
    }
}
