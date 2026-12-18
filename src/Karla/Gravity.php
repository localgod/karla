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
 * Where an operation such as crop or composite places its geometry.
 */
enum Gravity: string
{
    case NorthWest = 'NorthWest';
    case North = 'North';
    case NorthEast = 'NorthEast';
    case West = 'West';
    case Center = 'Center';
    case East = 'East';
    case SouthWest = 'SouthWest';
    case South = 'South';
    case SouthEast = 'SouthEast';
}
