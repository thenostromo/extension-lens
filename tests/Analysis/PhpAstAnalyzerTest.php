<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Analysis;

use ExtensionLens\Analysis\PhpAstAnalyzer;
use ExtensionLens\Analysis\SourceAnalysisService;
use ExtensionLens\Evidence\EvidenceValidator;
use ExtensionLens\Report\AnalysisStatus;
use ExtensionLens\Report\JsonReportRenderer;
use ExtensionLens\Report\SourceReport;
use ExtensionLens\Source\FileProcessingState;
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
            strlen('x');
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
        self::assertContains('make', $names);
        self::assertContains('DYNAMIC_FUNCTION_CALL', array_map(static fn ($item): string => $item->kind, $result->ast->unresolved));
        self::assertContains('DYNAMIC_METHOD_CALL', array_map(static fn ($item): string => $item->kind, $result->ast->unresolved));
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
