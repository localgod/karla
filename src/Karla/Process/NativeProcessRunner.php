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
use Karla\Exception\RuntimeException;

/**
 * Runs commands with proc_open() and an argument list, so no shell is involved and nothing needs escaping.
 */
final class NativeProcessRunner implements ProcessRunner
{
    #[\Override]
    public function run(Command $command): ProcessResult
    {
        // Error output goes to a temporary file, so a command that writes a lot to both streams can't block on a full
        // pipe while the other is being read
        $error = tmpfile();
        if ($error === false) {
            throw new RuntimeException('Could not create a temporary file for the error output');
        }
        $process = proc_open(
            $command->arguments,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => $error],
            $pipes,
            null,
            $command->environment === [] ? null : $command->environment
        );
        if (! is_resource($process)) {
            throw new RuntimeException('Could not run ' . $command);
        }

        fclose($pipes[0]);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $exitCode = proc_close($process);
        rewind($error);
        $errorOutput = (string) stream_get_contents($error);
        fclose($error);

        return new ProcessResult($output, $errorOutput, $exitCode);
    }
}
