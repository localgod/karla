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

use Karla\Command;

/**
 * Runs commands. Replace the default NativeProcessRunner to log commands, run them elsewhere or fake them in tests.
 */
interface ProcessRunner
{
    public function run(Command $command): ProcessResult;
}
