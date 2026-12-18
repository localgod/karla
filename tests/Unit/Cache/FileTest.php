<?php

declare(strict_types=1);

namespace Karla\Tests\Unit\Cache;

use Karla\Cache\File;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(File::class)]
final class FileTest extends TestCase
{
    #[Test]
    public function rejectsAMissingFolder(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Path not found');

        new File($this->tempDir() . '/missing');
    }

    #[Test]
    public function rejectsAFile(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Path not a directory');

        new File(self::fixture('demo.jpg'));
    }

    #[Test]
    public function rejectsAReadOnlyFolder(): void
    {
        $folder = $this->tempDir() . '/read-only';
        mkdir($folder);
        chmod($folder, 0555);
        if (is_writable($folder)) {
            self::markTestSkipped('Permissions are not enforced here (Windows or running as root).');
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Path not writable');

        new File($folder);
    }

    #[Test]
    public function storesAndFindsACachedFile(): void
    {
        $cache = new File($this->tempDir());
        $output = $this->tempDir() . '/output.png';
        copy(self::fixture('demo.jpg'), $output);
        $options = [' -resize "100x100>" '];

        self::assertFalse($cache->isCached(self::fixture('demo.jpg'), $output, $options));

        $cache->setCache(self::fixture('demo.jpg'), $output, $options);

        self::assertTrue($cache->isCached(self::fixture('demo.jpg'), $output, $options));
        self::assertFileEquals($output, $cache->getCached(self::fixture('demo.jpg'), $output, $options));
    }

    #[Test]
    public function acceptsShellEscapedFileNames(): void
    {
        $cache = new File($this->tempDir());
        $output = $this->tempDir() . '/output.png';
        copy(self::fixture('demo.jpg'), $output);

        $cache->setCache(escapeshellarg(self::fixture('demo.jpg')), escapeshellarg($output), []);

        self::assertTrue($cache->isCached(self::fixture('demo.jpg'), $output, []));
    }

    #[Test]
    public function namesTheCachedFileAfterTheOutputFormat(): void
    {
        $cached = (new File($this->tempDir()))->getCached(self::fixture('demo.jpg'), '/somewhere/out.png', []);

        self::assertStringStartsWith($this->tempDir() . '/', $cached);
        self::assertStringEndsWith('.png', $cached);
    }

    /**
     * @return iterable<string, array{list<string>, list<string>, bool}>
     */
    public static function optionPairs(): iterable
    {
        yield 'same options' => [['-flip'], ['-flip'], true];
        yield 'different options' => [['-resize 100x100'], ['-resize 200x200'], false];
        yield 'resize limits ignored' => [['-resize 100x100\>'], ['-resize 100x100'], true];
        yield 'crop repage ignored' => [['-crop 10x10+0+0 +repage'], ['-crop 10x10+0+0'], true];
        yield 'surrounding spaces ignored' => [[' -flip '], ['-flip'], true];
    }

    /**
     * @param list<string> $first
     * @param list<string> $second
     */
    #[Test]
    #[DataProvider('optionPairs')]
    public function sharesACachedFileOnlyForEquivalentOptions(array $first, array $second, bool $same): void
    {
        $cache = new File($this->tempDir());
        $firstFile = $cache->getCached('in.jpg', 'out.png', $first);
        $secondFile = $cache->getCached('in.jpg', 'out.png', $second);

        self::assertSame($same, $firstFile === $secondFile);
    }
}
