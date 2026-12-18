<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2013-05-26
 */

declare(strict_types=1);

namespace Karla\Action;

use Karla\Query;
use Karla\Action;

/**
 * Class for handling density action
 */
class Density implements Action
{
    /**
     * Set the density of the output image.
     *
     * @param int $width The width of the image
     * @param int $height The height of the image
     * @param bool $output If true, density is set for the resulting image;
     *                     if false, density is used for reading the input image
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly bool $output
    ) {
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('density', Query::ARGUMENT_TYPE_INPUT);
        $query->notWith('density', Query::ARGUMENT_TYPE_OUTPUT);

        if ($this->output) {
            $query->setOutputOption(" -density " . $this->width . "x" . $this->height);
        } else {
            $query->setInputOption(" -density " . $this->width . "x" . $this->height);
        }
        return $query;
    }
}
