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

namespace Karla;

/**
 * One command-line option: a flag, its values and where it goes in the command.
 */
final class Option
{
    /** @var list<string> */
    public readonly array $values;

    public function __construct(public readonly Placement $placement, public readonly string $flag, string ...$values)
    {
        $this->values = array_values($values);
    }

    /**
     * @return list<string>
     */
    public function arguments(): array
    {
        return [$this->flag, ...$this->values];
    }
}
