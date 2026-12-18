<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Cache;
use Karla\Karla;
use Karla\Tests\Support\ImageMagick;
use Karla\Tests\TestCase;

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
     * A Karla instance for the installed ImageMagick, with its version detected.
     */
    protected static function karla(?Cache $cache = null): Karla
    {
        return new Karla((string) ImageMagick::binPath(), $cache);
    }

    protected static function imageMagickVersion(): int
    {
        return (int) ImageMagick::version();
    }
}
