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
use Karla\Action;
use Karla\Support;
use Karla\Karla;
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling gravity action
 */
class Gravity implements Action
{
    /**
     * Construct a new gravity action
     *
     * @param \Karla\Program $program The program to use
     * @param string $gravity Gravity
     *
     * @throws \InvalidArgumentException If the supplied gravity is not supported by imagemagick.
     */
    public function __construct(Program $program, private readonly string $gravity)
    {
        if (! Support::gravity($program, $gravity)) {
            $message = 'The supplied gravity (' . $gravity . ') is not supported by imagemagick';
            throw new InvalidArgumentException($message);
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('gravity', Query::ARGUMENT_TYPE_INPUT);
        $query->setInputOption(" -gravity " . $this->gravity);
        return $query;
    }
}
