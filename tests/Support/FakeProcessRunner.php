<?php

declare(strict_types=1);

namespace Karla\Tests\Support;

use Karla\Command;
use Karla\Process\ProcessResult;
use Karla\Process\ProcessRunner;

/**
 * Records the commands it gets and answers them without running anything.
 */
final class FakeProcessRunner implements ProcessRunner
{
    /** @var list<Command> */
    public array $commands = [];

    /** @var list<array{string, ProcessResult}> Pattern on the command line => result */
    private array $results = [];

    /**
     * Answer commands whose arguments contain the given argument with a result; the latest matching answer wins.
     */
    public function answer(string $argument, string $output = '', string $error = '', int $exitCode = 0): self
    {
        $this->results[] = [$argument, new ProcessResult($output, $error, $exitCode)];

        return $this;
    }

    public function run(Command $command): ProcessResult
    {
        $this->commands[] = $command;
        foreach (array_reverse($this->results) as [$argument, $result]) {
            if (in_array($argument, $command->arguments, true)) {
                return $result;
            }
        }

        return new ProcessResult('', '', 0);
    }

    public function lastCommand(): Command
    {
        return $this->commands[array_key_last($this->commands)]
            ?? throw new \LogicException('No command was run');
    }
}
