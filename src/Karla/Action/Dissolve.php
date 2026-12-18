<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-12-18
 */

declare(strict_types=1);

namespace Karla\Action;

use Karla\Query;
use Karla\Action;

/**
 * Class for handling the composite dissolve action
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class Dissolve implements Action
{
    /**
     * Opacity of the change image, in percent
     *
     * @var int
     */
    private int $percent;

    /**
     * Construct a new dissolve action
     *
     * @param int $percent Opacity of the change image, from 0 (invisible) to 100 (opaque)
     *
     * @throws \InvalidArgumentException If the percentage is not between 0 and 100
     */
    public function __construct(int $percent)
    {
        if ($percent > 100 || $percent < 0) {
            $message = 'The supplied percentage (' . $percent . ') must be between 0 and 100';
            throw new \InvalidArgumentException($message);
        }
        $this->percent = $percent;
    }

    /**
     * (non-PHPdoc)
     *
     * @param Query $query The query to add the action to
     *
     * @see Action::perform()
     */
    public function perform(Query $query): Query
    {
        // The option is "-compose dissolve ...", so look for its -compose flag
        if ($query->isOptionSet('compose', $query->getInputOptions())) {
            throw new \BadMethodCallException("'dissolve()' can only be called once as in input argument..");
        }
        // The -composite operator's equivalent of the composite tool's -dissolve
        $query->setInputOption(' -compose dissolve -define compose:args=' . $this->percent);

        return $query;
    }
}
