<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Karla;
use Karla\Tests\Support\ImageMagick;
use Karla\Tests\TestCase;
use Karla\Version;

/**
 * Base class for tests that run the installed ImageMagick.
 *
 * Without ImageMagick these tests are skipped locally, but fail in CI so a broken installation can't pass unnoticed.
 */
abstract class IntegrationTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (ImageMagick::binPath() === null) {
            $message = 'ImageMagick was not found. Install it, or set IMAGEMAGICK_PATH to the folder with its binaries';
            getenv('CI') ? self::fail($message) : self::markTestSkipped($message);
        }
    }

    /**
     * Karla for the installed ImageMagick, with its version detected.
     */
    protected static function karla(): Karla
    {
        return new Karla((string) ImageMagick::binPath());
    }

    protected static function installedVersion(): Version
    {
        return Version::from((int) ImageMagick::version());
    }

    /**
     * Read a pixel's 8-bit RGB values, using ImageMagick's txt: format ("0,0: (r,g,b) ...").
     *
     * @return array{int, int, int}
     */
    protected function pixel(string $image, int $x, int $y): array
    {
        $text = $this->tempDir() . '/pixel-' . $x . '-' . $y . '.txt';
        self::karla()->convert($image)->crop(1, 1, $x, $y)->raw('-depth', '8')->save($text);
        $lines = file($text, FILE_IGNORE_NEW_LINES) ?: [];

        if (preg_match('/^0,0: \(\s*(\d+),\s*(\d+),\s*(\d+)/', $lines[1] ?? '', $rgb) !== 1) {
            self::fail('Unexpected txt: output: ' . ($lines[1] ?? ''));
        }

        return [(int) $rgb[1], (int) $rgb[2], (int) $rgb[3]];
    }
}
