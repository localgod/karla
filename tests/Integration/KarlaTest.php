<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Command;
use Karla\Karla;
use Karla\Listing;
use Karla\Option;
use Karla\Process\NativeProcessRunner;
use Karla\Tests\Support\ImageMagick;
use Karla\Tool;
use Karla\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Karla::class)]
#[CoversClass(Version::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(NativeProcessRunner::class)]
final class KarlaTest extends IntegrationTestCase
{
    #[Test]
    public function detectsTheInstalledVersion(): void
    {
        self::assertSame(self::installedVersion(), self::karla()->version());
    }

    #[Test]
    public function runsToolsWithRawArguments(): void
    {
        $output = self::karla()->raw(Tool::Identify, '-version')->output;

        self::assertStringContainsString('Version: ImageMagick ' . ImageMagick::version() . '.', $output);
    }

    /**
     * @return iterable<string, array{Listing, string, bool}>
     */
    public static function names(): iterable
    {
        foreach (['sRGB', 'srgb', 'Gray', 'CMYK'] as $colorspace) {
            yield 'colorspace ' . $colorspace => [Listing::Colorspace, $colorspace, true];
        }
        yield 'unknown colorspace' => [Listing::Colorspace, 'NotAColorspace', false];
        foreach (['JPEG', 'png', 'GIF'] as $format) {
            yield 'format ' . $format => [Listing::Format, $format, true];
        }
        yield 'unknown format' => [Listing::Format, 'NOTAFORMAT', false];
        foreach (['merge', 'Flatten', 'coalesce'] as $method) {
            yield 'layers ' . $method => [Listing::Layers, $method, true];
        }
        yield 'unknown layers method' => [Listing::Layers, 'NotAMethod', false];
    }

    #[Test]
    #[DataProvider('names')]
    public function findsNamesInImageMagicksLists(Listing $listing, string $name, bool $known): void
    {
        self::assertSame($known, self::karla()->supports($listing, $name));
    }

    /**
     * The configured folder must win over other ImageMagick binaries on PATH, and the bin path goes first on PATH so
     * ImageMagick finds its helper programs.
     */
    #[Test]
    #[RequiresOperatingSystem('Linux|Darwin')]
    public function runsTheConfiguredImageMagickEvenWithAnotherFirstOnPath(): void
    {
        $fake = $this->tempDir() . '/fake bin';
        mkdir($fake);
        foreach (['convert', 'magick', 'gs'] as $name) {
            file_put_contents($fake . '/' . $name, "#!/bin/sh\necho 'not ImageMagick' >&2\nexit 1\n");
            chmod($fake . '/' . $name, 0755);
        }
        $path = (string) getenv('PATH');
        putenv('PATH=' . $fake . PATH_SEPARATOR . $path);

        try {
            $saved = self::karla()->convert(self::fixture('demo.jpg'))->flip()->save($this->tempDir() . '/out.png');
        } finally {
            putenv('PATH=' . $path);
        }

        self::assertFileExists($saved);
    }
}
