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
 * A command to run: the program and its arguments, and the environment to run it in. It never passes through a shell.
 */
final class Command implements \Stringable
{
    /**
     * @param list<string> $arguments The program followed by its arguments
     * @param array<string, string> $environment Environment variables, or none to inherit PHP's
     */
    public function __construct(public readonly array $arguments, public readonly array $environment = [])
    {
    }

    /**
     * The command as a shell would show it, for logs and error messages.
     */
    #[\Override]
    public function __toString(): string
    {
        return implode(' ', array_map(
            static fn (string $argument): string => preg_match('#^[\w./:=+%@,-]+$#', $argument) === 1
                ? $argument
                : "'" . str_replace("'", "'\\''", $argument) . "'",
            $this->arguments
        ));
    }
}
