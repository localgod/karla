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
 * Unit of an image's resolution, as ImageMagick reports it.
 */
enum ResolutionUnit: string
{
    case PixelsPerInch = 'PixelsPerInch';
    case PixelsPerCentimeter = 'PixelsPerCentimeter';
}
