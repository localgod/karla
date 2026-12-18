<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\PathValidator;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(PathValidator::class)]
final class PathValidatorTest extends TestCase
{
    #[Test]
    public function returnsTheRealPathOfAFile(): void
    {
        $file = self::fixture('demo.jpg');

        self::assertSame($file, PathValidator::validatePath(dirname($file) . '/../fixtures/demo.jpg'));
    }

    #[Test]
    public function returnsTheRealPathOfADirectory(): void
    {
        $dir = dirname(self::fixture('demo.jpg'));

        self::assertSame($dir, PathValidator::validateDirectory($dir . '/../fixtures'));
    }

    #[Test]
    public function resolvesSymlinks(): void
    {
        $link = $this->tempDir() . '/link.jpg';
        if (! @symlink(self::fixture('demo.jpg'), $link)) {
            self::markTestSkipped('Creating symlinks is not allowed here.');
        }

        self::assertSame(self::fixture('demo.jpg'), PathValidator::validatePath($link));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidPaths(): iterable
    {
        yield 'null byte' => ["/tmp/file\0.jpg", 'Path contains null bytes'];
        yield 'missing file' => ['/non/existent/path/file.jpg', 'Invalid path'];
        yield 'traversal to a missing file' => ['/../../../../nonexistent_dir_12345/secret.txt', 'Invalid path'];
    }

    #[Test]
    #[DataProvider('invalidPaths')]
    public function rejectsInvalidPaths(string $path, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        PathValidator::validatePath($path);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidDirectories(): iterable
    {
        yield 'null byte' => ["/tmp\0/fakedir", 'Path contains null bytes'];
        yield 'missing directory' => ['/non/existent/directory', 'Invalid path'];
    }

    #[Test]
    #[DataProvider('invalidDirectories')]
    public function rejectsInvalidDirectories(string $path, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        PathValidator::validateDirectory($path);
    }

    #[Test]
    public function rejectsAFileAsADirectory(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Path is not a directory');

        PathValidator::validateDirectory(self::fixture('demo.jpg'));
    }
}
