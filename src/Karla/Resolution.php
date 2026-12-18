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
 * An image's resolution.
 */
final class Resolution
{
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly ResolutionUnit $unit
    ) {
    }

    /**
     * The same resolution in pixels per inch. There are 2.54 centimetres in an inch.
     */
    public function inPixelsPerInch(): self
    {
        return $this->unit === ResolutionUnit::PixelsPerInch
            ? $this
            : new self($this->x * 2.54, $this->y * 2.54, ResolutionUnit::PixelsPerInch);
    }
}
