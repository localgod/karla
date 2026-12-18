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
 * ImageMagick lists that differ between installations, see Karla::supports().
 */
enum Listing: string
{
    case Colorspace = 'colorspace';
    case Format = 'format';
    case Layers = 'layers';
}
