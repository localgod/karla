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
use Karla\Color;
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling bordercolor action
 */
class Bordercolor implements Action
{
    /**
     * Construct new bordercolor action
     *
     * @param string $color Color
     *
     * @throws \InvalidArgumentException If the color supplied could not be parsed.
     */
    public function __construct(private readonly string $color)
    {
        if (Color::validHexColor($color) || Color::validRgbColor($color) || Color::validColorName($color)) {
        } else {
            throw new InvalidArgumentException('The color supplied could not be parsed');
        }
    }

    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('bordercolor', \Karla\Query::ARGUMENT_TYPE_INPUT);
        if (Color::validColorName($this->color)) {
            $query->setInputOption(' -bordercolor ' . $this->color);
        } else {
            $query->setInputOption(' -bordercolor "' . $this->color . '"');
        }
        return $query;
    }
}
