<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\MetaData;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Parses identify output captured from ImageMagick 7 (tests/fixtures/identify/). Integration\IdentifyTest parses the
 * output of the installed ImageMagick, so ImageMagick 6's format is covered in CI.
 */
#[CoversClass(MetaData::class)]
final class MetaDataTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function demoImageOutput(): iterable
    {
        yield 'plain' => ['demo.txt', false];
        yield 'verbose' => ['demo-verbose.txt', true];
    }

    #[Test]
    #[DataProvider('demoImageOutput')]
    public function readsTheImageProperties(string $fixture, bool $verbose): void
    {
        $metaData = self::metaData($fixture, $verbose);

        self::assertSame('demo.jpg', $metaData->getFilename());
        self::assertSame('jpeg', $metaData->getFormat());
        self::assertSame(100, $metaData->getWidth());
        self::assertSame(100, $metaData->getHeight());
        self::assertSame([100, 100], $metaData->getGeometry());
        self::assertSame(8, $metaData->getDepth());
        self::assertSame('srgb', $metaData->getColorspace());
    }

    #[Test]
    #[DataProvider('demoImageOutput')]
    public function hasNoResolutionWhenTheImageHasNone(string $fixture, bool $verbose): void
    {
        $metaData = self::metaData($fixture, $verbose);

        self::assertNull($metaData->getResolutionWidth());
        self::assertNull($metaData->getResolutionHeight());
        self::assertSame('Pixels Per Inch', $metaData->getUnit());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function imagesAt300Ppi(): iterable
    {
        yield 'pixels per inch' => ['300ppi-verbose.txt'];
        yield 'pixels per centimetre, converted' => ['118ppcm-verbose.txt'];
    }

    #[Test]
    #[DataProvider('imagesAt300Ppi')]
    public function reportsTheResolutionInPixelsPerInch(string $fixture): void
    {
        $metaData = self::metaData($fixture, true);

        self::assertSame(300, $metaData->getResolutionWidth());
        self::assertSame(300, $metaData->getResolutionHeight());
        self::assertSame('Pixels Per Inch', $metaData->getUnit());
    }

    #[Test]
    public function readsAFileNameWithSpaces(): void
    {
        $output = str_replace('demo.jpg', '/photos/my demo.jpg', self::identifyOutput('demo.txt'));

        $metaData = new MetaData($output);

        self::assertSame('/photos/my demo.jpg', $metaData->getPathname());
        self::assertSame('jpeg', $metaData->getFormat());
        self::assertSame(8, $metaData->getDepth());
        self::assertSame('srgb', $metaData->getColorspace());
    }

    #[Test]
    #[DataProvider('demoImageOutput')]
    public function listsThePropertiesAsHtml(string $fixture, bool $verbose): void
    {
        self::assertStringStartsWith('<ul>', self::metaData($fixture, $verbose)->listRaw());
    }

    #[Test]
    public function hashesTheFileWithMd5(): void
    {
        $output = str_replace('demo.jpg', self::fixture('demo.jpg'), self::identifyOutput('demo.txt'));

        self::assertSame(md5_file(self::fixture('demo.jpg')), (new MetaData($output))->getHash());
    }

    #[Test]
    public function rejectsOtherHashAlgorithms(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('sha1 is not a supported hash algorithm');

        self::metaData('demo.txt', false)->getHash('sha1');
    }

    private static function metaData(string $fixture, bool $verbose): MetaData
    {
        return new MetaData(self::identifyOutput($fixture), $verbose);
    }

    private static function identifyOutput(string $fixture): string
    {
        return (string) file_get_contents(self::fixture('identify/' . $fixture));
    }
}
