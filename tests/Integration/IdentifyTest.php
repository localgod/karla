<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Command;
use Karla\Files;
use Karla\ImageInfo;
use Karla\Karla;
use Karla\Option;
use Karla\Resolution;
use Karla\ResolutionUnit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Identifies images with the installed ImageMagick, so its -format output is parsed on both versions.
 */
#[CoversClass(Karla::class)]
#[CoversClass(ImageInfo::class)]
#[CoversClass(Resolution::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(Files::class)]
final class IdentifyTest extends IntegrationTestCase
{
    #[Test]
    public function readsTheImageProperties(): void
    {
        $info = self::karla()->identify(self::fixture('demo.jpg'));

        self::assertSame(self::fixture('demo.jpg'), $info->path);
        self::assertSame([100, 100], [$info->width, $info->height]);
        self::assertSame('JPEG', $info->format);
        self::assertSame(8, $info->depth);
        self::assertSame('sRGB', $info->colorspace);
        self::assertNull($info->resolution);
    }

    #[Test]
    public function readsTheResolution(): void
    {
        $image = $this->tempDir() . '/300ppi.jpg';
        self::karla()->convert(self::fixture('demo.jpg'))->raw('-units', 'PixelsPerInch')->density(300)->save($image);

        self::assertEquals(
            new Resolution(300, 300, ResolutionUnit::PixelsPerInch),
            self::karla()->identify($image)->resolution
        );
    }

    #[Test]
    public function readsTheFirstFrameOfAnAnimation(): void
    {
        $animation = $this->tempDir() . '/animation.gif';
        $karla = self::karla();
        // A 20x20 frame followed by a 10x10 frame
        $karla->convert(self::fixture('demo.jpg'))
            ->resize(20, 20)
            ->raw('(', '+clone', '-resize', '10x10', ')')
            ->save($animation);

        $info = $karla->identify($animation);

        self::assertSame([20, 20], [$info->width, $info->height]);
        self::assertSame('GIF', $info->format);
    }

    #[Test]
    public function readsAFileNameWithSpaces(): void
    {
        $image = $this->tempDir() . '/my demo.jpg';
        copy(self::fixture('demo.jpg'), $image);

        $info = self::karla()->identify($image);

        // The path is resolved, which on Windows also turns / into \
        self::assertSame(realpath($image), $info->path);
        self::assertSame('JPEG', $info->format);
    }
}
