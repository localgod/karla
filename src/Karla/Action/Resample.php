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
 * @since    2013-05-26
 */

declare(strict_types=1);

namespace Karla\Action;

use Karla\Query;
use Karla\Action;

/**
 * Class for handling resample action
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class Resample implements Action
{
    /**
     * New width
     *
     * @var int
     */
    private int $newWidth;

    /**
     * New height
     *
     * @var int
     */
    private int $newHeight;

    /**
     * Construct a new size action
     *
     * @param int $newWidth New width
     * @param int|null $newHeight New height
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(int $newWidth, int|null $newHeight)
    {
        $this->newWidth = $newWidth;
        $newHeight == null ? $this->newHeight = 0 : $this->newHeight = $newHeight;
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
        $query->notWith('resample', Query::ARGUMENT_TYPE_INPUT);
        $query->notWith('resize', Query::ARGUMENT_TYPE_INPUT);

        // Double quotes work in both sh and the Windows command shell; single quotes are literal on Windows
        $option = ' -resample "' . $this->newWidth . 'x' . $this->newHeight . '" ';
        $query->setInputOption($option);

        return $query;
    }
}
