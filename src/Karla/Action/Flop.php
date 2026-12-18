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
 * Class for handling flop action
 */
class Flop implements Action
{
    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('flop', Query::ARGUMENT_TYPE_INPUT);
        $query->setInputOption(" -flop ");
        return $query;
    }
}
