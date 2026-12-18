<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\CommandResult;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(CommandResult::class)]
final class CommandResultTest extends TestCase
{
    #[Test]
    public function exposesOutputErrorAndExitCode(): void
    {
        $result = new CommandResult('out', 'err', 42);

        self::assertSame('out', $result->output);
        self::assertSame('err', $result->error);
        self::assertSame(42, $result->exitCode);
    }

    #[Test]
    public function succeedsOnlyWithExitCodeZero(): void
    {
        self::assertTrue((new CommandResult('output', '', 0))->isSuccess());
        self::assertFalse((new CommandResult('', 'some error', 1))->isSuccess());
    }

    #[Test]
    public function returnsTheOutputOnSuccess(): void
    {
        self::assertSame('expected output', (new CommandResult('expected output', '', 0))->getOutputOrThrow());
    }

    #[Test]
    public function throwsWithTheErrorOnFailure(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ImageMagick command failed (exit code 1): error message');

        (new CommandResult('', 'error message', 1))->getOutputOrThrow();
    }
}
