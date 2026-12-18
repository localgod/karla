<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Tests\TestCase;
use Karla\Tool;
use Karla\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Version::class)]
final class VersionTest extends TestCase
{
    /**
     * @return iterable<string, array{Version, Tool, list<string>}>
     */
    public static function tools(): iterable
    {
        yield 'ImageMagick 6 convert' => [Version::Six, Tool::Convert, ['convert']];
        yield 'ImageMagick 6 identify' => [Version::Six, Tool::Identify, ['identify']];
        yield 'ImageMagick 7 convert' => [Version::Seven, Tool::Convert, ['magick']];
        yield 'ImageMagick 7 identify' => [Version::Seven, Tool::Identify, ['magick', 'identify']];
    }

    /**
     * @param list<string> $expected Binary name followed by any subcommand
     */
    #[Test]
    #[DataProvider('tools')]
    public function startsEachToolWithTheRightBinary(Version $version, Tool $tool, array $expected): void
    {
        $arguments = $version->tool('/opt/im', $tool);

        $expected[0] = Version::binary('/opt/im', $expected[0]);
        self::assertSame($expected, $arguments);
    }

    #[Test]
    public function buildsTheBinaryPathWithTheExeSuffixOnWindows(): void
    {
        $expected = PHP_OS_FAMILY === 'Windows' ? 'C:\\IM' . DIRECTORY_SEPARATOR . 'magick.exe' : '/opt/im/magick';
        $binPath = PHP_OS_FAMILY === 'Windows' ? 'C:\\IM\\' : '/opt/im/';

        self::assertSame($expected, Version::binary($binPath, 'magick'));
    }
}
