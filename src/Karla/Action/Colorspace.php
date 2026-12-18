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
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling colorspace action
 */
class Colorspace implements Action
{
    /**
     * Construct a new size action
     *
     * @param \Karla\Program $program The program to use
     * @param string $colorspace Colorspace
     *
     * @throws \InvalidArgumentException If the supplied colorspace is not supported by imagemagick.
     */
    public function __construct(Program $program, private readonly string $colorspace)
    {
        if (! Support::colorSpace($program, $colorspace)) {
            $message = 'The supplied colorspace (' . $colorspace . ') is not supported by imagemagick';
            throw new InvalidArgumentException($message);
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('colorspace', Query::ARGUMENT_TYPE_OUTPUT);
        $query->setOutputOption(" -colorspace " . $this->colorspace . ' ');

        return $query;
    }
}
