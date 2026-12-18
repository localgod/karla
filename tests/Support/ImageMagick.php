<?php

declare(strict_types=1);

namespace Karla\Tests\Support;

use Karla\Platform;

/**
 * Finds the ImageMagick installation the integration tests run against.
 *
 * IMAGEMAGICK_PATH selects a folder; otherwise the first folder on PATH with ImageMagick's magick (7) or convert (6)
 * is used. A binary only counts when its -version output names ImageMagick, which skips Windows' own convert.exe.
 */
final class ImageMagick
{
    private static bool $located = false;

    private static ?string $binPath = null;

    private static ?int $version = null;

    /**
     * Folder with the ImageMagick binaries, with a trailing separator, or null when none was found.
     */
    public static function binPath(): ?string
    {
        self::locate();

        return self::$binPath;
    }

    /**
     * Major version of the ImageMagick found, or null when none was found.
     */
    public static function version(): ?int
    {
        self::locate();

        return self::$version;
    }

    private static function locate(): void
    {
        if (self::$located) {
            return;
        }
        self::$located = true;

        $configured = getenv('IMAGEMAGICK_PATH');
        $folders = $configured !== false && $configured !== ''
            ? [$configured]
            : explode(PATH_SEPARATOR, (string) getenv('PATH'));

        foreach ($folders as $folder) {
            if ($folder === '') {
                continue;
            }
            $folder = rtrim($folder, '/\\') . '/';
            foreach (['magick', 'convert'] as $name) {
                $binary = $folder . Platform::getBinary($name);
                if (! is_file($binary)) {
                    continue;
                }
                $output = shell_exec(escapeshellarg($binary) . ' -version 2>&1');
                if (is_string($output) && preg_match('/ImageMagick (\d+)/', $output, $matches) === 1) {
                    self::$binPath = $folder;
                    self::$version = (int) $matches[1];

                    return;
                }
            }
        }
    }
}
