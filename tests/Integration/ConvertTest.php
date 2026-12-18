<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Command;
use Karla\Convert;
use Karla\Exception\ProcessFailedException;
use Karla\Files;
use Karla\Gravity;
use Karla\ImageInfo;
use Karla\ImageType;
use Karla\Karla;
use Karla\Option;
use Karla\Process\NativeProcessRunner;
use Karla\Process\ProcessResult;
use Karla\ResizeMode;
use Karla\Resolution;
use Karla\Resource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Runs convert operations on the installed ImageMagick, so a command that version rejects fails the build.
 */
#[CoversClass(Convert::class)]
#[CoversClass(Karla::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(Files::class)]
#[CoversClass(NativeProcessRunner::class)]
#[CoversClass(ProcessResult::class)]
#[CoversClass(ProcessFailedException::class)]
#[CoversClass(ImageInfo::class)]
#[CoversClass(Resolution::class)]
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
        yield 'rotate' => ['png', static fn (Convert $c) => $c->rotate(45, 'gray')];
        yield 'flip' => ['jpg', static fn (Convert $c) => $c->flip()];
        yield 'flop' => ['jpg', static fn (Convert $c) => $c->flop()];
        yield 'flatten' => ['png', static fn (Convert $c) => $c->flatten()];
        yield 'strip' => ['jpg', static fn (Convert $c) => $c->strip()];
        yield 'type' => ['jpg', static fn (Convert $c) => $c->type(ImageType::Grayscale)];
        yield 'sepia' => ['jpg', static fn (Convert $c) => $c->sepia(80)];
        yield 'polaroid' => [
            'png',
            static fn (Convert $c) => $c->borderColor('#ffffff')->background('#000000')->polaroid(10),
        ];
        yield 'colorspace' => ['jpg', static fn (Convert $c) => $c->colorspace('Gray')];
        yield 'layers' => ['png', static fn (Convert $c) => $c->layers('merge')];
        yield 'gravity' => ['jpg', static fn (Convert $c) => $c->gravity(Gravity::Center)->crop(50, 50)];
        yield 'density' => ['jpg', static fn (Convert $c) => $c->density(150)];
        yield 'read density' => ['jpg', static fn (Convert $c) => $c->readDensity(150)];
        yield 'resample' => ['jpg', static fn (Convert $c) => $c->resample(36)];
        yield 'profiles' => [
            'jpg',
            static fn (Convert $c) => $c->removeProfile('*')->addProfile(self::fixture('sRGB_Color_Space_Profile.icm')),
        ];
        yield 'raw' => ['png', static fn (Convert $c) => $c->raw('-vignette', '5x65000')->raw('-blur', '0x2')];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('operations')]
    public function writesAReadableImage(string $extension, \Closure $operation): void
    {
        $output = $this->tempDir() . '/out.' . $extension;

        $operation(self::karla()->convert(self::fixture('demo.jpg')))->save($output);

        self::assertNotFalse(getimagesize($output), 'ImageMagick did not write a readable image');
    }

    /**
     * @return iterable<string, array{\Closure(Convert): Convert, int, int}>
     */
    public static function sizes(): iterable
    {
        // The demo image is 100x100
        yield 'fit' => [static fn (Convert $c) => $c->resize(50, 25), 25, 25];
        yield 'never enlarge' => [static fn (Convert $c) => $c->resize(200, 200), 100, 100];
        yield 'enlarge' => [static fn (Convert $c) => $c->resize(200, 200, ResizeMode::Fit, true), 200, 200];
        yield 'stretch' => [static fn (Convert $c) => $c->resize(50, 20, ResizeMode::Stretch), 50, 20];
        yield 'fill then crop to a square' => [
            static fn (Convert $c) => $c->resize(60, 30, ResizeMode::Fill)->gravity(Gravity::Center)->crop(60, 30),
            60,
            30,
        ];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('sizes')]
    public function producesTheExpectedSize(\Closure $operation, int $width, int $height): void
    {
        $output = $this->tempDir() . '/out.png';

        $operation(self::karla()->convert(self::fixture('demo.jpg')))->save($output);

        $info = self::karla()->identify($output);
        self::assertSame([$width, $height], [$info->width, $info->height]);
    }

    #[Test]
    public function appliesSettingsToTheOperationsAfterThem(): void
    {
        $output = $this->tempDir() . '/rotated.png';

        self::karla()->convert(self::fixture('demo.jpg'))->rotate(45, '#ff0000')->save($output);

        self::assertSame([255, 0, 0], $this->pixel($output, 0, 0), 'The corner should have the rotate background');
    }

    #[Test]
    public function writesTheResolutionInPixelsPerCentimetre(): void
    {
        $output = $this->tempDir() . '/resolution.jpg';

        self::karla()->convert(self::fixture('demo.jpg'))
            ->raw('-units', 'PixelsPerCentimeter')
            ->density(118)
            ->save($output);

        $resolution = self::karla()->identify($output)->resolution;
        self::assertNotNull($resolution);
        self::assertEqualsWithDelta(300, $resolution->inPixelsPerInch()->x, 0.5);
    }

    #[Test]
    public function readsAndWritesExplicitFormats(): void
    {
        $output = $this->tempDir() . '/image.dat';

        self::karla()->convert(self::fixture('demo.jpg'), 'jpeg')->save($output, 'png');

        self::assertSame('PNG', self::karla()->identify($output, 'png')->format);
    }

    #[Test]
    public function failsWhenTheInputIsNotThePinnedFormat(): void
    {
        $this->expectException(ProcessFailedException::class);

        self::karla()->convert(self::fixture('demo.jpg'), 'png')->save($this->tempDir() . '/out.png');
    }

    #[Test]
    public function throwsWithImageMagicksErrorOnFailure(): void
    {
        try {
            self::karla()->convert(self::fixture('demo.jpg'))
                ->raw('-nosuchoption')
                ->save($this->tempDir() . '/out.png');
            self::fail('No exception');
        } catch (ProcessFailedException $exception) {
            self::assertNotSame(0, $exception->result->exitCode);
            self::assertStringContainsString('nosuchoption', $exception->getMessage());
            self::assertFileDoesNotExist($this->tempDir() . '/out.png');
        }
    }

    #[Test]
    public function enforcesResourceLimits(): void
    {
        $this->expectException(ProcessFailedException::class);

        // The demo image is 100 pixels wide
        self::karla()->withLimit(Resource::Width, '50')
            ->convert(self::fixture('demo.jpg'))
            ->save($this->tempDir() . '/out.png');
    }
}
