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
 * Class for handling rotate action
 */
class Rotate implements Action
{
    /**
     * Rotate image
     *
     * @param int $degree Degrees to rotate the image
     *
     * @throws \InvalidArgumentException if degree is not an integer value
     */
    public function __construct(private readonly int $degree)
    {
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('rotate', Query::ARGUMENT_TYPE_INPUT);
        $query->setInputOption(' -rotate "' . $this->degree . '"');
        return $query;
    }
}
