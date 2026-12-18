<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Platform;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Platform::class)]
final class PlatformTest extends TestCase
{
    #[Test]
    public function detectsWindowsFromThePhpOsFamily(): void
    {
        self::assertSame(PHP_OS_FAMILY === 'Windows', Platform::isWindows());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function binaries(): iterable
    {
        yield 'convert' => ['convert'];
        yield 'magick' => ['magick'];
        yield 'empty' => [''];
    }

    #[Test]
    #[DataProvider('binaries')]
    public function addsTheExeSuffixOnlyOnWindows(string $binary): void
    {
        self::assertSame($binary . (PHP_OS_FAMILY === 'Windows' ? '.exe' : ''), Platform::getBinary($binary));
    }

    #[Test]
    public function quotesTheExecutablePathOnWindowsAndPrefixesItOnUnix(): void
    {
        $expected = Platform::isWindows()
            ? '"C:/Program Files/ImageMagick/magick.exe"'
            : 'export PATH=$PATH:/usr/bin/;magick';
        $binPath = Platform::isWindows() ? 'C:/Program Files/ImageMagick/' : 'export PATH=$PATH:/usr/bin/;';

        self::assertSame($expected, Platform::getExecutable($binPath, Platform::getBinary('magick')));
    }
}
