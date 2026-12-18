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
 * How Convert::resize() fits the image to the given size.
 */
enum ResizeMode
{
    /** Fit inside the size, keeping the aspect ratio */
    case Fit;

    /** Cover the size, keeping the aspect ratio; combine with crop() to cut off the rest */
    case Fill;

    /** Use exactly the size, ignoring the aspect ratio */
    case Stretch;
}
