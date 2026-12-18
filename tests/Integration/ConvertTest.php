<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\CommandBuilder;
use Karla\CommandResult;
use Karla\Karla;
use Karla\MetaData;
use Karla\Program\Convert;
use Karla\Program\Identify;
use Karla\Program\ImageMagick;
use Karla\Query;
use Karla\Support;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Runs convert operations on the installed ImageMagick, so a command that version rejects fails the build.
 */
#[CoversClass(Karla::class)]
#[CoversClass(Convert::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
#[CoversClass(CommandResult::class)]
#[CoversClass(Query::class)]
#[CoversClass(Support::class)]
#[CoversClass(Identify::class)]
#[CoversClass(MetaData::class)]
#[CoversNamespace('Karla\\Action')]
final class ConvertTest extends IntegrationTestCase
{
    /**
     * @return iterable<string, array{string, \Closure(Convert): Convert}>
     */
    public static function operations(): iterable
    {
        yield 'format' => ['png', static fn (Convert $c) => $c];
        yield 'resize' => ['jpg', static fn (Convert $c) => $c->resize(50, 50)];
        yield 'quality' => ['jpg', static fn (Convert $c) => $c->quality(10)];
        yield 'crop' => ['jpg', static fn (Convert $c) => $c->crop(50, 50, 25, 25)];
        yield 'flip' => ['jpg', static fn (Convert $c) => $c->flip()];
        yield 'flop' => ['jpg', static fn (Convert $c) => $c->flop()];
        yield 'type' => ['jpg', static fn (Convert $c) => $c->type('Grayscale')];
        yield 'sepia' => ['jpg', static fn (Convert $c) => $c->sepia(80)];
        yield 'polaroid' => [
            'png',
            static fn (Convert $c) => $c->polaroid(10)->bordercolor('#ffffff')->background('#000000'),
        ];
        yield 'rotate' => ['png', static fn (Convert $c) => $c->rotate(45, 'gray')];
        yield 'colorspace' => ['jpg', static fn (Convert $c) => $c->colorspace('Gray')];
        yield 'strip' => ['jpg', static fn (Convert $c) => $c->strip()];
        yield 'flatten' => ['png', static fn (Convert $c) => $c->flatten()];
        yield 'layers' => ['png', static fn (Convert $c) => $c->layers('merge')];
        yield 'gravity' => ['jpg', static fn (Convert $c) => $c->gravity('center')->crop(50, 50)];
        yield 'density' => ['jpg', static fn (Convert $c) => $c->density(150, 150, false)];
        yield 'resample' => ['jpg', static fn (Convert $c) => $c->resample(36, 36)];
        yield 'size' => ['jpg', static fn (Convert $c) => $c->size(100, 100)];
        yield 'profile' => [
            'jpg',
            static fn (Convert $c) => $c->profile(self::fixture('sRGB_Color_Space_Profile.icm')),
        ];
        yield 'raw' => ['png', static fn (Convert $c) => $c->raw('-vignette 5x65000 -gaussian-blur 20')];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('operations')]
    public function writesAReadableImage(string $extension, \Closure $operation): void
    {
        $output = $this->tempDir() . '/out.' . $extension;

        $operation(self::karla()->convert()->input(self::fixture('demo.jpg')))->output($output)->execute();

        self::assertFileExists($output, 'ImageMagick did not write an image');
        self::assertNotFalse(getimagesize($output), 'ImageMagick wrote an unreadable image');
    }

    #[Test]
    public function appliesSettingsToTheOperatorsBeforeThem(): void
    {
        // ImageMagick's txt: format lists each pixel, e.g. "0,0: (255,0,0)  #FF0000  red"
        $output = $this->tempDir() . '/rotate.txt';

        self::karla()->convert()->input(self::fixture('demo.jpg'))->rotate(45, '#ff0000')->output($output)->execute();

        $pixels = file($output, FILE_IGNORE_NEW_LINES) ?: [];
        self::assertMatchesRegularExpression('/^0,0: .* #FF0000/i', $pixels[1] ?? '');
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function resolutions(): iterable
    {
        yield 'pixels per inch' => ['PixelsPerInch', 300];
        // 118 pixels per centimetre is 299.72 pixels per inch
        yield 'pixels per centimetre' => ['PixelsPerCentimeter', 118];
    }

    #[Test]
    #[DataProvider('resolutions')]
    public function writesAResolutionThatIdentifyReadsBackInPixelsPerInch(string $units, int $density): void
    {
        $file = $this->tempDir() . '/resolution.jpg';
        self::karla()->convert()
            ->input(self::fixture('demo.jpg'))
            ->raw('-units ' . $units . ' -density ' . $density)
            ->output($file)
            ->execute();

        $metaData = self::karla()->identify()->in($file)->verbose()->execute(true, false);

        self::assertInstanceOf(MetaData::class, $metaData);
        self::assertSame(300, $metaData->getResolutionWidth());
        self::assertSame(300, $metaData->getResolutionHeight());
        self::assertSame('Pixels Per Inch', $metaData->getUnit());
    }

    #[Test]
    public function executeWithResultReportsSuccess(): void
    {
        $result = self::karla()->convert()
            ->input(self::fixture('demo.jpg'))
            ->output($this->tempDir() . '/out.png')
            ->executeWithResult();

        self::assertTrue($result->isSuccess());
        self::assertFileExists($this->tempDir() . '/out.png');
    }

    #[Test]
    public function executeWithResultReportsImageMagicksError(): void
    {
        $result = self::karla()->convert()
            ->input(self::fixture('demo.jpg'))
            ->raw('-nosuchoption')
            ->output($this->tempDir() . '/out.png')
            ->executeWithResult();

        self::assertFalse($result->isSuccess());
        self::assertNotSame(0, $result->exitCode);
        self::assertStringContainsString('nosuchoption', $result->error);
    }

    /**
     * Operations whose names are checked against ImageMagick's own lists, with their arguments on ImageMagick 6 and 7.
     *
     * @return iterable<string, array{\Closure(Convert): Convert, string, string}>
     */
    public static function validatedOperations(): iterable
    {
        yield 'gravity' => [
            static fn (Convert $c) => $c->gravity('center'),
            '-gravity center {in} {out}',
            '{in} -gravity center {out}',
        ];
        yield 'layers' => [
            static fn (Convert $c) => $c->layers('flatten'),
            '-layers flatten {in} {out}',
            '{in} -layers flatten {out}',
        ];
        yield 'type' => [
            static fn (Convert $c) => $c->type('Grayscale'),
            '{in} -type Grayscale {out}',
            '{in} -type Grayscale {out}',
        ];
        yield 'colorspace' => [
            static fn (Convert $c) => $c->colorspace('rgb'),
            '{in} -colorspace rgb {out}',
            '{in} -colorspace rgb {out}',
        ];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('validatedOperations')]
    public function buildsValidatedOperations(\Closure $operation, string $im6, string $im7): void
    {
        $output = $this->tempDir() . '/out.png';

        $convert = self::karla()->convert()->input(self::fixture('demo.jpg'));

        $command = $operation($convert)->output($output)->getCommand();

        $arguments = strtr(self::imageMagickVersion() >= 7 ? $im7 : $im6, [
            '{in}' => self::demoImage(),
            '{out}' => escapeshellarg($output),
        ]);
        self::assertCommand(self::imageMagickVersion(), 'convert', $arguments, $command);
    }

    /**
     * @return iterable<string, array{\Closure(Convert): Convert}>
     */
    public static function unknownNames(): iterable
    {
        yield 'gravity' => [static fn (Convert $c) => $c->gravity('Nowhere')];
        yield 'layers' => [static fn (Convert $c) => $c->layers('christmas')];
        yield 'type' => [static fn (Convert $c) => $c->type('Christmas')];
        yield 'colorspace' => [static fn (Convert $c) => $c->colorspace('brg')];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('unknownNames')]
    public function rejectsNamesImageMagickDoesNotKnow(\Closure $operation): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $operation(self::karla()->convert()->input(self::fixture('demo.jpg')));
    }

    /**
     * @return iterable<string, array{\Closure(Convert): Convert}>
     */
    public static function repeatedValidatedOperations(): iterable
    {
        yield 'gravity' => [static fn (Convert $c) => $c->gravity('center')->gravity('center')];
        yield 'type' => [static fn (Convert $c) => $c->type('Grayscale')->type('Grayscale')];
        yield 'colorspace' => [static fn (Convert $c) => $c->colorspace('rgb')->colorspace('rgb')];
    }

    /**
     * @param \Closure(Convert): Convert $operations
     */
    #[Test]
    #[DataProvider('repeatedValidatedOperations')]
    public function rejectsRepeatedValidatedOperations(\Closure $operations): void
    {
        $this->expectException(\BadMethodCallException::class);

        $operations(self::karla()->convert()->input(self::fixture('demo.jpg')));
    }
}
