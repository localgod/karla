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
 * Image types for Convert::type().
 */
enum ImageType: string
{
    case Bilevel = 'Bilevel';
    case Grayscale = 'Grayscale';
    case GrayscaleAlpha = 'GrayscaleAlpha';
    case Palette = 'Palette';
    case PaletteAlpha = 'PaletteAlpha';
    case PaletteBilevelAlpha = 'PaletteBilevelAlpha';
    case TrueColor = 'TrueColor';
    case TrueColorAlpha = 'TrueColorAlpha';
    case ColorSeparation = 'ColorSeparation';
    case ColorSeparationAlpha = 'ColorSeparationAlpha';
    case Optimize = 'Optimize';
}
