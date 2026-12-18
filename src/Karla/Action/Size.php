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
 * Class for handling size action
 */
class Size implements Action
{
    /**
     * Construct a new size action
     *
     * @param int|null $width New width
     * @param int|null $height New height
     */
    public function __construct(private readonly int|null $width, private readonly int|null $height)
    {
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('size', Query::ARGUMENT_TYPE_INPUT);

        $query->setInputOption(" -size " . $this->width . "x" . $this->height . " ");

        return $query;
    }
}
