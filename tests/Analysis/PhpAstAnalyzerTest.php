<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Analysis;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\Evidence;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Evidence\Fact;
use ExtensionLens\Evidence\UnresolvedReference;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\SourceReport;
use ExtensionLens\Source\FileProcessingState;
use ExtensionLens\Source\IndexedFile;
use ExtensionLens\Source\ScanIssue;
use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\ScanLimits;
use ExtensionLens\Source\SourceFileType;
use ExtensionLens\Source\SourceIndex;
use ExtensionLens\Source\SourceScanner;
use FilesystemIterator;
use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class PhpAstAnalyzerTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/extension-lens-ast-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($this->root));
    }

    protected function tearDown(): void
    {
        self::removeTree($this->root);
    }

    public function testExtractsDeclarationsAttributesConditionsAndStaticCallNames(): void
    {
        $this->write('src/Example.php', <<<'PHP'
<?php
namespace Demo\Plugin;
use Demo\Base as ParentClass;
use Demo\Contracts\Runnable;

#[\Attribute]
class Example extends ParentClass implements Runnable
{
    #[\Deprecated]
    public function run(): void
    {
        if (true) {
            \strlen('x');
            $this->handle();
            static::make();
        } else {
            $dynamicFunction();
            $this->{$method}();
        }
    }
}
interface Runnable {}
trait Shared {}
enum Mode { case Ready; }
function helper() {}
PHP);

        $result = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);
        $kinds = array_column(array_map(static fn ($fact): array => $fact->toArray(), $result->ast->facts), 'kind');
        $names = array_column(array_map(static fn ($fact): array => $fact->toArray(), $result->ast->facts), 'name');

        self::assertSame(AnalysisStatus::Complete, $result->status);
        self::assertContains('NAMESPACE', $kinds);
        self::assertContains('CLASS', $kinds);
        self::assertContains('INTERFACE', $kinds);
        self::assertContains('TRAIT', $kinds);
        self::assertContains('ENUM', $kinds);
        self::assertContains('INHERITANCE', $kinds);
        self::assertContains('IMPLEMENTS', $kinds);
        self::assertContains('METHOD', $kinds);
        self::assertContains('FUNCTION', $kinds);
        self::assertContains('ATTRIBUTE', $kinds);
        self::assertContains('CONDITION', $kinds);
        self::assertContains('FUNCTION_CALL', $kinds);
        self::assertContains('METHOD_CALL', $kinds);
        self::assertContains('STATIC_METHOD_CALL', $kinds);
        self::assertContains('strlen', $names);
        self::assertContains('static::make', $names);
        self::assertContains('Demo\\Plugin\\Example', $names);
        self::assertContains('Demo\\Plugin\\Runnable', $names);
        self::assertContains('Demo\\Plugin\\Shared', $names);
        self::assertContains('Demo\\Plugin\\Mode', $names);
        self::assertContains('Demo\\Plugin\\helper', $names);
        self::assertContains('DYNAMIC_FUNCTION_CALL', array_map(static fn ($item): string => $item->kind, $result->ast->unresolved));
        self::assertContains('DYNAMIC_METHOD_CALL', array_map(static fn ($item): string => $item->kind, $result->ast->unresolved));
    }


    public function testNameResolverProducesFullyQualifiedNamesAliasesAndAttributeOwners(): void
    {
        $this->write('Names.php', <<<'PHP'
<?php
namespace First\Area;
use Shopware\Core\Framework\Context as ShopContext;
use function Shared\Tools\work as runWork;
#[ShopContext]
class SharedName extends ShopContext implements \Countable
{
    #[ShopContext]
    public function execute(#[ShopContext] ShopContext $context): int
    {
        runWork();
        \strlen('x');
        return count([]);
    }
}
function helper(): void {}
namespace Second\Area;
function helper(): void {}
class SharedName {}
PHP);

        $result = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);
        $facts = $result->ast->facts;
        $find = static fn (string $kind, string $name): array => array_values(array_filter($facts, static fn (Fact $fact): bool => $fact->kind === $kind && $fact->name === $name));

        self::assertContains('First\\Area\\SharedName', array_map(static fn (Fact $fact): string => $fact->name, $find('CLASS', 'First\\Area\\SharedName')));
        self::assertContains('Second\\Area\\SharedName', array_map(static fn (Fact $fact): string => $fact->name, $find('CLASS', 'Second\\Area\\SharedName')));
        self::assertNotEmpty($find('FUNCTION', 'First\\Area\\helper'));
        self::assertNotEmpty($find('FUNCTION', 'Second\\Area\\helper'));
        self::assertNotEmpty($find('INHERITANCE', 'Shopware\\Core\\Framework\\Context'));
        self::assertNotEmpty($find('IMPLEMENTS', 'Countable'));
        self::assertNotEmpty($find('IMPORT_CLASS', 'Shopware\\Core\\Framework\\Context'));
        self::assertNotEmpty($find('IMPORT_FUNCTION', 'Shared\\Tools\\work'));
        self::assertNotEmpty($find('FUNCTION_CALL', 'Shared\\Tools\\work'));
        self::assertNotEmpty($find('FUNCTION_CALL', 'strlen'));
        self::assertSame('runWork', $find('FUNCTION_CALL', 'Shared\\Tools\\work')[0]->details['original_name']);
        self::assertSame('STATIC', $find('FUNCTION_CALL', 'Shared\\Tools\\work')[0]->details['resolution']);

        $attributes = $find('ATTRIBUTE', 'Shopware\\Core\\Framework\\Context');
        self::assertCount(3, $attributes);
        self::assertContains('CLASS', array_map(static fn (Fact $fact): ?string => $fact->details['owner_kind'] ?? null, $attributes));
        self::assertContains('METHOD', array_map(static fn (Fact $fact): ?string => $fact->details['owner_kind'] ?? null, $attributes));
        self::assertContains('PARAMETER', array_map(static fn (Fact $fact): ?string => $fact->details['owner_kind'] ?? null, $attributes));
    }

    public function testAmbiguousFunctionNameIsUnresolvedAndFirstClassCallableIsNotAFunctionCall(): void
    {
        $this->write('Callable.php', <<<'PHP'
<?php
namespace CallableCase;
function helper(): void {}
function useNames(): void
{
    helper();
    $a = strlen(...);
    $b = $this->run(...);
    $c = \CallableCase\Factory::make(...);
}
PHP);

        $result = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);
        $calls = array_values(array_filter($result->ast->facts, static fn (Fact $fact): bool => $fact->kind === 'FUNCTION_CALL'));
        $references = array_values(array_filter($result->ast->facts, static fn (Fact $fact): bool => str_ends_with($fact->kind, 'CALLABLE_REFERENCE')));

        self::assertSame([], $calls);
        self::assertCount(2, $references);
        self::assertContains('AMBIGUOUS_FUNCTION_NAME', array_map(static fn (UnresolvedReference $reference): string => $reference->kind, $result->ast->unresolved));
        self::assertContains('AMBIGUOUS_FUNCTION_CALLABLE_REFERENCE', array_map(static fn (UnresolvedReference $reference): string => $reference->kind, $result->ast->unresolved));
        self::assertNotContains('STATIC_METHOD_CALL', array_map(static fn (Fact $fact): string => $fact->kind, $result->ast->facts));
    }

    public function testNameResolutionErrorsDiscardFileFactsAndMakeResultPartial(): void
    {
        $this->write('ConflictingAliases.php', "<?php\nnamespace Conflicts;\nuse Vendor\\Thing as Item;\nuse Other\\Thing as Item;\nclass BrokenName extends Item {}\n");
        $this->write('Good.php', "<?php\nclass GoodName {}\n");

        $result = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);

        self::assertSame(AnalysisStatus::Partial, $result->status);
        self::assertNotContains('BrokenName', array_map(static fn (Fact $fact): string => $fact->name, $result->ast->facts));
        self::assertContains('GoodName', array_map(static fn (Fact $fact): string => $fact->name, $result->ast->facts));
        self::assertContains(ScanIssueKind::PhpNameResolutionError, array_map(static fn (ScanIssue $issue): ScanIssueKind => $issue->kind, $result->ast->sourceIndex->issues));
    }

    public function testInvalidUtf8SourceProducesSafePartialReport(): void
    {
        $this->write('Binary.php', "<?php\nclass Binary { // \xFF\n}\n");
        $this->write("invalid-\xFF.php", "<?php class Hidden {}\n");

        $analysis = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);
        $json = (new JsonReportRenderer())->render(new SourceReport($this->root, $analysis));
        $report = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(AnalysisStatus::Partial, $analysis->status);
        self::assertSame('PARTIAL', $report['analysis']['status']);
        self::assertContains(ScanIssueKind::InvalidSourceEncoding, array_map(static fn (ScanIssue $issue): ScanIssueKind => $issue->kind, $analysis->ast->sourceIndex->issues));
        self::assertContains(ScanIssueKind::InvalidPathEncoding, array_map(static fn (ScanIssue $issue): ScanIssueKind => $issue->kind, $analysis->ast->sourceIndex->issues));
        self::assertSame([], $analysis->ast->facts);
        self::assertSame([], $analysis->ast->evidence);
    }

    public function testFactAndUnresolvedLimitsBoundReportCollections(): void
    {
        $this->write('Dense.php', <<<'PHP'
<?php
function dense(): void { $this->a(); $this->{$method}(); $this->b(); $this->{$other}(); }
PHP);
        $limits = new ScanLimits(maxFacts: 2, maxUnresolved: 1);
        $analysis = (new SourceAnalysisService(new SourceScanner($limits), new PhpAstAnalyzer($limits), new EvidenceValidator()))->analyze($this->root);

        self::assertCount(2, $analysis->ast->facts);
        self::assertCount(1, $analysis->ast->unresolved);
        self::assertSame(AnalysisStatus::Partial, $analysis->status);
        self::assertContains(ScanIssueKind::FactsLimit, array_map(static fn (ScanIssue $issue): ScanIssueKind => $issue->kind, $analysis->ast->sourceIndex->issues));
        self::assertContains(ScanIssueKind::UnresolvedLimit, array_map(static fn (ScanIssue $issue): ScanIssueKind => $issue->kind, $analysis->ast->sourceIndex->issues));
    }

    public function testEvidenceValidatorRejectsBrokenReferencesAndPaths(): void
    {
        $bytes = "<?php\nclass Checked {}\n";
        $file = new IndexedFile('Checked.php', SourceFileType::Php, strlen($bytes), hash('sha256', $bytes), 2, FileProcessingState::Parsed, $bytes);
        $index = new SourceIndex($this->root, [$file], [], 1, strlen($bytes));
        $good = new Evidence('ev-' . str_repeat('a', 64), 'Checked.php', 2, 2, $file->sha256);
        $fact = new Fact('fact-' . str_repeat('b', 64), 'CLASS', 'Checked', 'DIRECT_CODE_FACT', 'ev-' . str_repeat('c', 64));
        $validator = new EvidenceValidator();

        foreach ([
            [[$good], [$fact]],
            [[new Evidence('ev-' . str_repeat('d', 64), 'Checked.php', 2, 2, str_repeat('0', 64))], []],
            [[new Evidence('ev-' . str_repeat('e', 64), 'Checked.php', 0, 3, $file->sha256)], []],
            [[$good, $good], []],
            [[new Evidence('ev-' . str_repeat('f', 64), '../Checked.php', 2, 2, $file->sha256)], []],
            [[new Evidence('ev-' . str_repeat('1', 64), '\\\\server\\share.php', 2, 2, $file->sha256)], []],
        ] as [$evidence, $facts]) {
            try {
                $validator->validate($index, $evidence, $facts);
                self::fail('Expected evidence integrity validation to reject malformed data.');
            } catch (\LogicException) {
                self::assertTrue(true);
            }
        }

        try {
            $validator->validate($index, [$good], [], [new UnresolvedReference('DYNAMIC', 'missing.php', 1, 'unresolved')]);
            self::fail('Expected unresolved reference validation to reject a missing file.');
        } catch (\LogicException) {
            self::assertTrue(true);
        }
        try {
            $validator->validate($index, [$good], [], [new UnresolvedReference('DYNAMIC', 'Checked.php', 3, 'unresolved')]);
            self::fail('Expected unresolved reference validation to reject an invalid line.');
        } catch (\LogicException) {
            self::assertTrue(true);
        }
        try {
            $validator->validate($index, [$good], [], [new UnresolvedReference('DYNAMIC', '../Checked.php', 1, 'unresolved')]);
            self::fail('Expected unresolved reference validation to reject a parent path.');
        } catch (\LogicException) {
            self::assertTrue(true);
        }
    }

    public function testReportIntegrityRejectsNotAnalyzedPayloadAndCoverageMismatch(): void
    {
        $index = new SourceIndex($this->root, [], [], 0, 0);
        $fact = new Fact('fact-invalid', 'CLASS', 'Ghost', 'DIRECT_CODE_FACT', 'ev-invalid');
        $evidence = new Evidence('ev-invalid', 'Ghost.php', 1, 1, str_repeat('0', 64));
        $ast = new \ExtensionLens\Analysis\AstAnalysisResult($index, [$fact], [$evidence], []);
        $coverage = [
            'visited_entries' => 0,
            'indexed_files' => 0,
            'indexed_bytes' => 0,
            'php_files' => 0,
            'parsed_php_files' => 0,
            'parse_error_php_files' => 0,
            'excluded_entries' => 0,
            'limit_issues' => 0,
            'facts' => 1,
            'unresolved_references' => 0,
        ];
        $invalid = new \ExtensionLens\Analysis\SourceAnalysisResult($ast, AnalysisStatus::NotAnalyzed, $coverage);

        $this->expectException(\LogicException::class);
        (new SourceReport($this->root, $invalid))->toArray();
    }

    public function testReportIntegrityRejectsCoverageThatDisagreesWithIndexedFiles(): void
    {
        $this->write('Valid.php', "<?php\nclass Valid {}\n");
        $analysis = (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);
        $coverage = $analysis->coverage;
        $coverage['indexed_files'] = 0;
        $invalid = new \ExtensionLens\Analysis\SourceAnalysisResult($analysis->ast, $analysis->status, $coverage);

        $this->expectException(\LogicException::class);
        (new SourceReport($this->root, $invalid))->toArray();
    }

    public function testMalformedPhpDoesNotStopAnalysisOfOtherFiles(): void
    {
        $broken = file_get_contents(__DIR__ . '/../fixtures/php/malformed.php.fixture');
        $this->write('Broken.php', $broken);
        $this->write('Good.php', "<?php\nclass Good {}\n");

        $result = (new PhpAstAnalyzer())->analyze((new SourceScanner())->scan($this->root));
        $states = array_column(array_map(static fn ($file): array => $file->toArray(), $result->sourceIndex->files), 'state', 'path');
        $names = array_map(static fn ($fact): string => $fact->name, $result->facts);

        self::assertSame(FileProcessingState::ParseError->value, $states['Broken.php']);
        self::assertSame(FileProcessingState::Parsed->value, $states['Good.php']);
        self::assertContains('Good', $names);
        self::assertSame(1, count(array_filter($result->sourceIndex->issues, static fn ($issue): bool => $issue->kind->value === 'PHP_PARSE_ERROR')));
    }

    public function testAstUsesTheExactSnapshotThatWasHashedAndDoesNotExecuteSource(): void
    {
        $sentinel = $this->root . '/sentinel.txt';
        $original = "<?php\nfile_put_contents(" . var_export($sentinel, true) . ", 'executed');\nclass SnapshotBefore {}\n";
        $this->write('Snapshot.php', $original);
        $index = (new SourceScanner())->scan($this->root);
        file_put_contents($this->root . '/Snapshot.php', "<?php class SnapshotAfter {}\n");

        $result = (new PhpAstAnalyzer())->analyze($index);
        $file = $result->sourceIndex->files[0];
        $classNames = array_map(static fn ($fact): string => $fact->name, array_filter($result->facts, static fn ($fact): bool => $fact->kind === 'CLASS'));

        self::assertFalse(file_exists($sentinel));
        self::assertSame(hash('sha256', $original), $file->sha256);
        self::assertContains('SnapshotBefore', $classNames);
        self::assertNotContains('SnapshotAfter', $classNames);
        self::assertSame($file->sha256, $result->evidence[0]->sha256);
    }

    public function testEvidenceReferencesIndexedRelativePathsAndSchemaV2Validates(): void
    {
        $this->write('src/Example.php', "<?php\nnamespace Test;\nclass Example {}\n");
        $service = new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator());
        $analysis = $service->analyze($this->root);
        $report = json_decode((new JsonReportRenderer())->render(new SourceReport($this->root, $analysis)), flags: JSON_THROW_ON_ERROR);
        $schema = json_decode(file_get_contents(__DIR__ . '/../../docs/schemas/report-v2.schema.json'), flags: JSON_THROW_ON_ERROR);

        $validationResult = (new Validator())->validate($report, $schema);
        self::assertTrue($validationResult->isValid(), implode("\n", self::formatValidationError($validationResult->error())));
        self::assertSame('SOURCE_INDEX', $report->analysis->stage);
        self::assertNotEmpty($report->evidence);
        foreach ($report->evidence as $item) {
            self::assertFalse(str_starts_with($item->path, '/'));
            self::assertSame('src/Example.php', $item->path);
            self::assertSame($analysis->ast->sourceIndex->files[0]->sha256, $item->sha256);
            self::assertGreaterThanOrEqual(1, $item->start_line);
            self::assertGreaterThanOrEqual($item->start_line, $item->end_line);
        }
        foreach ($report->facts as $fact) {
            self::assertSame('DIRECT_CODE_FACT', $fact->classification);
        }
    }

    public function testResultIsDeterministicAndEmptyDirectoryIsNotAnalyzed(): void
    {
        $service = new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator());
        $empty = $service->analyze($this->root);
        self::assertSame(AnalysisStatus::NotAnalyzed, $empty->status);

        $this->write('Example.php', "<?php\nclass Stable {}\n");
        $first = $service->analyze($this->root);
        $second = $service->analyze($this->root);

        self::assertSame(AnalysisStatus::Complete, $first->status);
        self::assertSame(
            json_encode((new SourceReport($this->root, $first))->toArray(), JSON_THROW_ON_ERROR),
            json_encode((new SourceReport($this->root, $second))->toArray(), JSON_THROW_ON_ERROR),
        );
    }

    public function testAnalysisDoesNotExecutePhpSource(): void
    {
        $sentinel = $this->root . '/must-not-exist.txt';
        $this->write('ExecutableTrap.php', "<?php\nfile_put_contents(" . var_export($sentinel, true) . ", 'executed');\n");

        (new SourceAnalysisService(new SourceScanner(), new PhpAstAnalyzer(), new EvidenceValidator()))->analyze($this->root);

        self::assertFileDoesNotExist($sentinel);
    }

    private function write(string $relativePath, string $contents): void
    {
        $path = $this->root . '/' . $relativePath;
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($path, $contents);
    }

    /** @return list<string> */
    private static function formatValidationError(?ValidationError $error): array
    {
        if ($error === null) {
            return [];
        }

        $messages = [$error->keyword() . ' at ' . implode('.', $error->data()->fullPath()) . ': ' . $error->message()];
        foreach ($error->subErrors() as $subError) {
            array_push($messages, ...self::formatValidationError($subError));
        }

        return $messages;
    }

    private static function removeTree(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }
        if (!is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            if ($item->isLink() || $item->isFile()) {
                @unlink($item->getPathname());
            } elseif ($item->isDir()) {
                @rmdir($item->getPathname());
            }
        }
        @rmdir($path);
    }
}
