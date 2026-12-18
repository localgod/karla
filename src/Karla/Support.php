<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2013-05-26
 */

declare(strict_types=1);

namespace Karla;

use Karla\Platform;
use Karla\Program;
use Karla\Program\Identify;
use Karla\Program\Convert;
use Karla\Program\ImageMagick;
use Karla\Program\Composite;
use Karla\Exception\BadMethodCallException;

/**
 * Class for querying for supported features
 */
class Support
{
    /**
     * Get the appropriate binary for -list commands.
     * For ImageMagick 7, use 'magick'.
     * For ImageMagick 6, use 'convert' or 'identify' (Composite doesn't support -list).
     *
     * @param Program $program Program instance to extract binary path from
     */
    private static function getListBinary(Program $program): string
    {
        $binary = self::resolveListBinary($program);

        // Quote the full path on Windows so install locations with spaces work
        return Platform::isWindows() ? escapeshellarg($binary) : $binary;
    }

    /**
     * Resolve the binary path to use for -list commands.
     *
     * @param Program $program Program instance
     */
    private static function resolveListBinary(Program $program): string
    {
        $binary = $program->getBinary();

        // For Composite programs in IM6, we need to use 'convert' instead
        // because 'composite' doesn't support -list commands
        if ($program instanceof Composite) {
            // If binary contains 'magick', it's IM7 - use as-is
            if (str_contains($binary, 'magick')) {
                return $binary;
            }

            // IM6 - use convert from the same place. The binary is a bin path prefix plus the program (on Unix
            // "export PATH=...;composite"), so swap the program name rather than building a path from dirname().
            $compositeBin = Platform::getBinary('composite');
            if (! str_ends_with($binary, $compositeBin)) {
                return $binary;
            }

            return substr($binary, 0, -strlen($compositeBin)) . Platform::getBinary('convert');
        }

        // For Convert and Identify, use their binary as-is (they support -list)
        return $binary;
    }

    /**
     * Check if a gravity is supported by ImageMagick.
     *
     * @param Program $program Program to check
     * @param string $gravity Gravity to check
     *
     * @throws \BadMethodCallException if called in a wrong context
     */
    public static function gravity(Program $program, string $gravity): bool
    {
        self::requireProgram($program, Convert::class, Composite::class);

        return self::isListed($program, 'gravity', $gravity);
    }

    /**
     * Check if a image type is supported by ImageMagick.
     *
     * @param Program $program Program to check
     * @param string $type Image type to check
     *
     * @throws \BadMethodCallException if called in a wrong context
     */
    public static function imageTypes(Program $program, string $type): bool
    {
        self::requireProgram($program, Convert::class, Identify::class);

        return self::isListed($program, 'type', $type);
    }

    /**
     * Check if a colorspace is supported by ImageMagick.
     *
     * @param Program $program Program to check
     * @param string $colorSpace Colorspace to check
     *
     * @throws \BadMethodCallException if called in a wrong context
     */
    public static function colorSpace(Program $program, string $colorSpace): bool
    {
        self::requireProgram($program, Convert::class, Identify::class);

        return self::isListed($program, 'colorspace', $colorSpace);
    }

    /**
     * Check if a layer method is supported by ImageMagick.
     *
     * @param Program $program Program to check
     * @param string $method Layer method to check
     *
     * @throws \BadMethodCallException if called in a wrong context
     */
    public static function layerMethod(Program $program, string $method): bool
    {
        self::requireProgram($program, Convert::class, Identify::class);

        return self::isListed($program, 'layers', $method);
    }

    /**
     * Check if a file format is supported by ImageMagick.
     *
     * @param Program $program Program to check
     * @param string $format Format to check
     *
     * @throws \BadMethodCallException if called in a wrong context
     */
    public static function supportedFormat(Program $program, string $format): bool
    {
        self::requireProgram($program, Convert::class, Identify::class);

        // Format lines start with the name, e.g. "     JPEG* JPEG      rw-   Joint Photographic Experts Group"
        $formats = array_map(
            static fn (string $line): string => preg_match('/^\s*([A-Z0-9]+)/', $line, $matches) === 1
                ? strtolower($matches[1])
                : '',
            self::listEntries($program, 'format')
        );

        return in_array(strtolower(trim($format)), $formats, true);
    }

    /**
     * Throw unless the program is one of the given classes, the programs whose binary can list the values.
     *
     * @param class-string<Program> ...$classes
     *
     * @throws \BadMethodCallException
     */
    private static function requireProgram(Program $program, string ...$classes): void
    {
        foreach ($classes as $class) {
            if ($program instanceof $class) {
                return;
            }
        }

        $message = 'This method can not be used in this context. (' . $program::class . ')';
        throw new BadMethodCallException($message);
    }

    /**
     * Whether a name is in one of ImageMagick's lists, ignoring case and surrounding spaces.
     */
    private static function isListed(Program $program, string $list, string $name): bool
    {
        $entries = array_map(
            static fn (string $entry): string => strtolower(trim($entry)),
            self::listEntries($program, $list)
        );

        return in_array(strtolower(trim($name)), $entries, true);
    }

    /**
     * The lines of "<binary> -list <list>", or none when ImageMagick printed nothing.
     *
     * @return list<string>
     */
    private static function listEntries(Program $program, string $list): array
    {
        $output = shell_exec(self::getListBinary($program) . ' -list ' . $list . ' 2>&1');
        if (! is_string($output) || trim($output) === '') {
            return [];
        }

        return explode("\n", $output);
    }
}
