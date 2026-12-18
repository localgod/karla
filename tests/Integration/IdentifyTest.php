<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\CommandBuilder;
use Karla\MetaData;
use Karla\Program\Identify;
use Karla\Program\ImageMagick;
use Karla\Query;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Identifies the demo image with the installed ImageMagick, and parses its output in that version's format.
 */
#[CoversClass(Identify::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
#[CoversClass(Query::class)]
#[CoversClass(MetaData::class)]
final class IdentifyTest extends IntegrationTestCase
{
    #[Test]
    public function returnsImageMagicksDescription(): void
    {
        $description = self::karla()->identify()->in(self::fixture('demo.jpg'))->execute();

        self::assertIsString($description);
        self::assertMatchesRegularExpression('/demo\.jpg JPEG 100x100 100x100\+0\+0 8-bit sRGB/', $description);
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function outputFormats(): iterable
    {
        yield 'plain' => [false];
        yield 'verbose' => [true];
    }

    #[Test]
    #[DataProvider('outputFormats')]
    public function parsesTheImageProperties(bool $verbose): void
    {
        $identify = self::karla()->identify()->in(self::fixture('demo.jpg'));
        if ($verbose) {
            $identify->verbose();
        }

        $metaData = $identify->execute(true, false);

        self::assertInstanceOf(MetaData::class, $metaData);
        self::assertSame(self::fixture('demo.jpg'), $metaData->getPathname());
        self::assertSame('jpeg', $metaData->getFormat());
        self::assertSame([100, 100], $metaData->getGeometry());
        self::assertSame(8, $metaData->getDepth());
        self::assertSame('srgb', $metaData->getColorspace());
        self::assertNull($metaData->getResolutionWidth());
        self::assertSame(md5_file(self::fixture('demo.jpg')), $metaData->getHash());
    }

    #[Test]
    public function keepsTheOptionsWhenAskedNotToReset(): void
    {
        $identify = self::karla()->identify()->in(self::fixture('demo.jpg'))->verbose();

        $identify->execute(false);

        self::assertSame(['-verbose '], $identify->getQuery()->getInputOptions());
    }

    #[Test]
    public function resetsTheOptionsByDefault(): void
    {
        $identify = self::karla()->identify()->in(self::fixture('demo.jpg'))->verbose();

        $identify->execute();

        self::assertSame([], $identify->getQuery()->getInputOptions());
    }
}
