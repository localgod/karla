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

namespace Karla\Exception;

use Karla\Command;
use Karla\Process\ProcessResult;

/**
 * ImageMagick exited with an error
 */
class ProcessFailedException extends RuntimeException
{
    public function __construct(public readonly Command $command, public readonly ProcessResult $result)
    {
        $error = trim($result->error) !== '' ? trim($result->error) : 'no error output';
        parent::__construct(sprintf('ImageMagick failed (exit code %d): %s', $result->exitCode, $error));
    }
}
