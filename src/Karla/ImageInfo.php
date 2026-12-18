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
 * Properties of an image, see Karla::identify(). For an animation or multi-page file, they describe the first frame.
 */
final class ImageInfo
{
    /**
     * @param string $path Absolute path of the image
     * @param string $format ImageMagick's name for the file format, such as JPEG or PNG
     * @param int $depth Bits per channel
     * @param string $colorspace Such as sRGB, Gray or CMYK
     * @param ?Resolution $resolution Null when the image doesn't define one
     */
    public function __construct(
        public readonly string $path,
        public readonly int $width,
        public readonly int $height,
        public readonly string $format,
        public readonly int $depth,
        public readonly string $colorspace,
        public readonly ?Resolution $resolution
    ) {
    }
}
