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

namespace Karla\Process;

/**
 * What a command printed and how it exited.
 */
final class ProcessResult
{
    public function __construct(
        public readonly string $output,
        public readonly string $error,
        public readonly int $exitCode
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->exitCode === 0;
    }
}
