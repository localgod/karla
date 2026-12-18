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
 * Resources ImageMagick can be limited in, see Karla::withLimit() and ImageMagick's -limit.
 */
enum Resource: string
{
    case Area = 'area';
    case Disk = 'disk';
    case File = 'file';
    case Height = 'height';
    case Map = 'map';
    case Memory = 'memory';
    case Thread = 'thread';
    case Time = 'time';
    case Width = 'width';
}
