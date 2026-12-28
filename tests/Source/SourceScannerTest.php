<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Source;

use ExtensionLens\Source\ScanIssueKind;
use ExtensionLens\Source\ScanLimits;
use ExtensionLens\Source\SourceFileType;
use ExtensionLens\Source\SourceScanner;
use FilesystemIterator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class CountingTestStreamWrapper
{
    public static int $urlStatCalls = 0;

    public function url_stat(string $path, int $flags): array|false
    {
        ++self::$urlStatCalls;

        return false;
    }
}

final class SourceScannerTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/extension-lens-scanner-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($this->root));
    }

    protected function tearDown(): void
    {
        self::removeTree($this->root);
    }

    public function testIndexesSupportedFormatsAndExcludesHiddenDependenciesAndUnsupportedFiles(): void
    {
        $files = [
            'src/Example.php' => "<?php\nclass Example {}\n",
            'Resources/config.xml' => '<config/>',
            'manifest.json' => '{}',
            'config.yaml' => "key: value\n",
            'config.yml' => "key: value\n",
            'admin.js' => 'const enabled = true;',
            'admin.ts' => 'const enabled: boolean = true;',
            'template.twig' => '{{ value }}',
            'README.md' => '# ignored',
            '.hidden.php' => '<?php class Hidden {}',
            'vendor/Dependency.php' => '<?php class Dependency {}',
            'node_modules/package/index.js' => 'module.exports = {}',
            'cache/generated.php' => '<?php class Cached {}',
        ];
        foreach ($files as $path => $contents) {
            $this->write($path, $contents);
        }

        $outside = $this->root . '-outside.php';
        file_put_contents($outside, '<?php class Outside {}');
        self::assertTrue(symlink($outside, $this->root . '/outside.php'));

        $index = (new SourceScanner())->scan($this->root);
        $paths = array_map(static fn ($file): string => $file->path, $index->files);

        self::assertSame([
            'Resources/config.xml',
            'admin.js',
            'admin.ts',
            'config.yaml',
            'config.yml',
            'manifest.json',
            'src/Example.php',
            'template.twig',
        ], $paths);
        self::assertContains(ScanIssueKind::ExcludedHidden, array_map(static fn ($issue) => $issue->kind, $index->issues));
        self::assertContains(ScanIssueKind::ExcludedDirectory, array_map(static fn ($issue) => $issue->kind, $index->issues));
        self::assertContains(ScanIssueKind::ExcludedSymlink, array_map(static fn ($issue) => $issue->kind, $index->issues));
        self::assertContains(ScanIssueKind::UnsupportedFile, array_map(static fn ($issue) => $issue->kind, $index->issues));
        self::removeTree($outside);
    }

    public function testDoesNotOpenFifoOrOtherSpecialFiles(): void
    {
        if (!function_exists('posix_mkfifo')) {
            self::markTestSkipped('POSIX FIFO creation is not available.');
        }
        self::assertTrue(posix_mkfifo($this->root . '/blocked.php', 0600));

        $index = (new SourceScanner())->scan($this->root);

        self::assertSame([], $index->files);
        self::assertSame(ScanIssueKind::ExcludedSpecialFile, $index->issues[0]->kind);
    }

    public function testIndexContainsSizeDigestLineCountAndDeterministicOrder(): void
    {
        $contents = "<?php\r\nclass A {}\r\n";
        $this->write('z.php', '<?php');
        $this->write('a.php', $contents);
        $scanner = new SourceScanner();
        $first = $scanner->scan($this->root);
        $second = $scanner->scan($this->root);

        self::assertSame($first->toArray(), $second->toArray());
        self::assertSame('a.php', $first->files[0]->path);
        self::assertSame(strlen($contents), $first->files[0]->size);
        self::assertSame(hash('sha256', $contents), $first->files[0]->sha256);
        self::assertSame(2, $first->files[0]->lineCount);
        self::assertSame(SourceFileType::Php, $first->files[0]->type);
    }

    public function testLimitsCanBeReducedForVisitedEntriesIndexedFilesFileBytesTotalBytesAndDepth(): void
    {
        $this->write('a.php', '1234');
        $this->write('b.php', '5678');

        $visited = (new SourceScanner(new ScanLimits(maxVisitedEntries: 1)))->scan($this->root);
        self::assertSame(0, $visited->visitedEntries, 'An overflowing directory is not indexed as an arbitrary partial listing.');
        self::assertSame(ScanIssueKind::VisitedEntriesLimit, $visited->issues[0]->kind);

        $indexed = (new SourceScanner(new ScanLimits(maxIndexedFiles: 1)))->scan($this->root);
        self::assertCount(1, $indexed->files);
        self::assertContains(ScanIssueKind::IndexedFilesLimit, array_map(static fn ($issue) => $issue->kind, $indexed->issues));

        $fileBytes = (new SourceScanner(new ScanLimits(maxFileBytes: 3)))->scan($this->root);
        self::assertContains(ScanIssueKind::FileSizeLimit, array_map(static fn ($issue) => $issue->kind, $fileBytes->issues));

        $totalBytes = (new SourceScanner(new ScanLimits(maxTotalBytes: 6)))->scan($this->root);
        self::assertCount(1, $totalBytes->files);
        self::assertContains(ScanIssueKind::TotalBytesLimit, array_map(static fn ($issue) => $issue->kind, $totalBytes->issues));

        $this->write('nested/deeper/file.php', '<?php');
        $depth = (new SourceScanner(new ScanLimits(maxDirectoryDepth: 1)))->scan($this->root);
        self::assertContains(ScanIssueKind::DirectoryDepthLimit, array_map(static fn ($issue) => $issue->kind, $depth->issues));
    }

    public function testRootComposerManifestIsIndexedBeforeOtherRootFilesAtTheFileLimit(): void
    {
        $this->write('A.php', '<?php class FirstAlphabetically {}');
        $this->write('composer.json', '{"name":"fixture/shopware","type":"shopware-platform-plugin"}');

        $index = (new SourceScanner(new ScanLimits(maxIndexedFiles: 1)))->scan($this->root);

        self::assertCount(1, $index->files);
        self::assertSame('composer.json', $index->files[0]->path);
        self::assertContains(ScanIssueKind::IndexedFilesLimit, array_map(static fn ($issue) => $issue->kind, $index->issues));
    }

    public function testDirectoryOverflowIsBoundedExplicitAndDeterministic(): void
    {
        for ($index = 0; $index < 20; ++$index) {
            $this->write(sprintf('file-%02d.php', $index), '<?php');
        }
        $scanner = new SourceScanner(new ScanLimits(maxVisitedEntries: 4));
        $first = $scanner->scan($this->root);
        $second = $scanner->scan($this->root);

        self::assertLessThanOrEqual(4, $first->visitedEntries);
        self::assertContains(ScanIssueKind::VisitedEntriesLimit, array_map(static fn ($issue) => $issue->kind, $first->issues));
        self::assertSame($first->toArray(), $second->toArray());
    }

    public function testDirectoryOverflowDoesNotDependOnFilesystemEnumerationOrder(): void
    {
        $firstRoot = $this->root . '-first';
        $secondRoot = $this->root . '-second';
        self::assertTrue(mkdir($firstRoot));
        self::assertTrue(mkdir($secondRoot));
        foreach (['a.php', 'b.php', 'c.php'] as $name) {
            file_put_contents($firstRoot . '/' . $name, '<?php');
        }
        foreach (['c.php', 'b.php', 'a.php'] as $name) {
            file_put_contents($secondRoot . '/' . $name, '<?php');
        }

        try {
            $limits = new ScanLimits(maxVisitedEntries: 2);
            $first = (new SourceScanner($limits))->scan($firstRoot);
            $second = (new SourceScanner($limits))->scan($secondRoot);

            self::assertSame([], $first->files);
            self::assertSame([], $second->files);
            self::assertSame($first->visitedEntries, $second->visitedEntries);
            self::assertSame(
                array_map(static fn ($issue): array => [$issue->kind, $issue->path], $first->issues),
                array_map(static fn ($issue): array => [$issue->kind, $issue->path], $second->issues),
            );
        } finally {
            self::removeTree($firstRoot);
            self::removeTree($secondRoot);
        }
    }

    public function testMissingDirectoryIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SourceScanner())->scan($this->root . '/missing');
    }

    public function testRejectsStreamWrappersBeforeUrlStat(): void
    {
        CountingTestStreamWrapper::$urlStatCalls = 0;
        self::assertTrue(stream_wrapper_register('extensionlens-test', CountingTestStreamWrapper::class));
        try {
            try {
                (new SourceScanner())->scan('extensionlens-test://remote/extension');
                self::fail('Expected stream wrapper path to be rejected.');
            } catch (InvalidArgumentException) {
                self::assertSame(0, CountingTestStreamWrapper::$urlStatCalls);
            }
        } finally {
            stream_wrapper_unregister('extensionlens-test');
        }
    }

    public function testAllowsCanonicalRootSymlinkButSkipsNestedSymlinksAndPrefixSibling(): void
    {
        $outside = $this->root . '-sibling';
        self::assertTrue(mkdir($outside));
        file_put_contents($outside . '/Outside.php', "<?php class Outside {}\n");
        self::assertTrue(symlink($outside, $this->root . '/linked-directory'));
        self::assertTrue(symlink($outside . '/Outside.php', $this->root . '/linked-file.php'));

        $rootLink = $this->root . '-root-link';
        self::assertTrue(symlink($this->root, $rootLink));
        try {
            $index = (new SourceScanner())->scan($rootLink);
            self::assertSame([], $index->files);
            self::assertSame(2, count(array_filter($index->issues, static fn ($issue): bool => $issue->kind === ScanIssueKind::ExcludedSymlink)));
            self::assertNotContains('Outside.php', array_map(static fn ($file): string => $file->path, $index->files));
        } finally {
            unlink($rootLink);
            self::removeTree($outside);
        }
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
            if ($item->isLink() || !$item->isDir()) {
                @unlink($item->getPathname());
            } elseif ($item->isDir()) {
                @rmdir($item->getPathname());
            }
        }
        @rmdir($path);
    }
}
