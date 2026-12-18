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
use Karla\Exception\RangeException;

/**
 * Class for handling quality action
 */
class Quality implements Action
{
    /**
     * Construct a new quality action
     *
     * @param int $quality Quality
     * @param string $format Format
     *
     * @throws \InvalidArgumentException
     * @throws \RangeException
     */
    public function __construct(private readonly int $quality, string $format)
    {
        if (! preg_match('/^jpeg|jpg|png$/', $format)) {
            $message = "'quality()' is only supported for the jpeg and png format. Used (" . $format . ")";
            throw new InvalidArgumentException($message);
        }
        if (! ($quality >= 0 && $quality <= 100)) {
            $message = "quality argument must be between 0 and 100 both inclusive. Used (" . $quality . ")";
            throw new RangeException($message);
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('quality', Query::ARGUMENT_TYPE_INPUT);

        $query->setInputOption(" -quality " . $this->quality);
        return $query;
    }
}
