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
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling sepia action
 */
class Sepia implements Action
{
    /**
     * Construct a new size action
     *
     * @param int $threshold Threshold
     *
     * @throws \InvalidArgumentException If The supplied threshold is not between 0 and 100
     */
    public function __construct(private readonly int $threshold)
    {
        if ($threshold > 100 || $threshold < 0) {
            $message = 'The supplied threshold (' . $threshold . ') must be between 0 and 100';
            throw new InvalidArgumentException($message);
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('sepia-tone', Query::ARGUMENT_TYPE_OUTPUT);
        $query->setOutputOption(" -sepia-tone " . $this->threshold . '% ');

        return $query;
    }
}
