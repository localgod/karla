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

/**
 * ImageMagick major version. Version 7 runs every tool through magick; version 6 has a binary per tool.
 */
enum Version: int
{
    case Six = 6;
    case Seven = 7;

    /**
     * The arguments that start a tool, e.g. ['/usr/bin/magick', 'identify'] or ['/usr/bin/identify'].
     *
     * @return list<string>
     */
    public function tool(string $binPath, Tool $tool): array
    {
        if ($this === self::Six) {
            return [self::binary($binPath, $tool->value)];
        }

        $magick = self::binary($binPath, 'magick');

        return $tool === Tool::Convert ? [$magick] : [$magick, $tool->value];
    }

    /**
     * Full path of a binary in the bin path, with .exe on Windows.
     */
    public static function binary(string $binPath, string $name): string
    {
        return rtrim($binPath, '/\\') . DIRECTORY_SEPARATOR . $name . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    }
}
