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

use Karla\Program;
use Karla\Query;
use Karla\Support;
use Karla\Action;
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling type action
 */
class Type implements Action
{
    /**
     * Create a new type action
     *
     * @param \Karla\Program $program
     *            The program to use
     * @param string $type
     *            The type to use
     *
     * @throws \InvalidArgumentException If the supplied colorspace is not supported by imagemagick
     */
    public function __construct(Program $program, private readonly string $type)
    {
        if (! Support::imageTypes($program, $type)) {
            $message = 'The supplied type (' . $type . ') is not supported by imagemagick';
            throw new InvalidArgumentException($message);
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('type', Query::ARGUMENT_TYPE_OUTPUT);

        $query->setOutputOption(" -type " . $this->type . ' ');
        return $query;
    }
}
