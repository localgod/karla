<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-12-18
 */

declare(strict_types=1);

namespace Karla;

use Karla\Exception\InvalidArgumentException;

/**
 * Checks the files Karla passes to ImageMagick.
 *
 * @internal
 */
final class Files
{
    /**
     * Resolve an existing input file to its absolute path, so a crafted relative path can't point elsewhere.
     *
     * @throws InvalidArgumentException If the path contains a null byte or the file doesn't exist
     */
    public static function input(string $path): string
    {
        self::rejectNullBytes($path);
        $resolved = is_file($path) ? realpath($path) : false;
        if ($resolved === false) {
            throw new InvalidArgumentException('The input file (' . $path . ') does not exist');
        }

        return $resolved;
    }

    /**
     * Check that an output file can be written.
     *
     * @throws InvalidArgumentException If the path contains a null byte or its folder is missing or not writable
     */
    public static function output(string $path): string
    {
        self::rejectNullBytes($path);
        $folder = dirname($path);
        if (! is_dir($folder)) {
            throw new InvalidArgumentException('The output folder (' . $folder . ') does not exist');
        }
        if (! is_writable($folder)) {
            throw new InvalidArgumentException('The output folder (' . $folder . ') is not writable');
        }

        return $path;
    }

    /**
     * Prefix a file with a format, such as "jpeg:photo.jpg", so ImageMagick doesn't guess it from the content.
     */
    public static function withFormat(string $path, ?string $format): string
    {
        if ($format === null) {
            return $path;
        }
        if (preg_match('/^[a-z0-9]+$/i', $format) !== 1) {
            throw new InvalidArgumentException('Invalid format: ' . $format);
        }

        return $format . ':' . $path;
    }

    private static function rejectNullBytes(string $path): void
    {
        if (str_contains($path, "\0")) {
            throw new InvalidArgumentException('Path contains null bytes');
        }
    }
}
