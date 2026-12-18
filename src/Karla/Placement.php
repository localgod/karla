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
 * Where an option goes in a command: read settings, input images, then everything else in the order it was added.
 *
 * ImageMagick applies settings such as -gravity to the operations after them, so the order of calls matters:
 * gravity(Gravity::Center)->crop(100, 100) crops the centre. Both ImageMagick 6 and 7 accept this order.
 */
enum Placement
{
    /** Settings for reading the input, such as -density for a PDF or -size for raw pixels */
    case BeforeInput;

    /** Settings and operations, in the order they are added */
    case AfterInput;
}
