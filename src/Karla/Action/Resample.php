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
 * Class for handling resample action
 */
class Resample implements Action
{
    private readonly int $newWidth;

    private readonly int $newHeight;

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
        $this->newHeight = $newHeight ?? 0;
    }

    #[\Override]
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
