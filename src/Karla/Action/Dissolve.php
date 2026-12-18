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

namespace Karla\Action;

use Karla\Query;
use Karla\Action;
use Karla\Exception\BadMethodCallException;
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling the composite dissolve action
 */
class Dissolve implements Action
{
    /**
     * Construct a new dissolve action
     *
     * @param int $percent Opacity of the change image, from 0 (invisible) to 100 (opaque)
     *
     * @throws \InvalidArgumentException If the percentage is not between 0 and 100
     */
    public function __construct(private readonly int $percent)
    {
        if ($percent > 100 || $percent < 0) {
            $message = 'The supplied percentage (' . $percent . ') must be between 0 and 100';
            throw new InvalidArgumentException($message);
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        // The option is "-compose dissolve ...", so look for its -compose flag
        if ($query->isOptionSet('compose', $query->getInputOptions())) {
            throw new BadMethodCallException("'dissolve()' can only be called once as in input argument..");
        }
        // The -composite operator's equivalent of the composite tool's -dissolve
        $query->setInputOption(' -compose dissolve -define compose:args=' . $this->percent);

        return $query;
    }
}
