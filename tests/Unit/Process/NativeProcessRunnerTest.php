<?php

declare(strict_types=1);

namespace Karla\Tests\Unit\Process;

use Karla\Command;
use Karla\Process\NativeProcessRunner;
use Karla\Process\ProcessResult;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Runs PHP itself as the child process, so these tests don't need ImageMagick.
 */
#[CoversClass(NativeProcessRunner::class)]
#[CoversClass(ProcessResult::class)]
final class NativeProcessRunnerTest extends TestCase
{
    #[Test]
    public function returnsOutputErrorAndExitCode(): void
    {
        $result = self::php('fwrite(STDOUT, "out"); fwrite(STDERR, "err"); exit(3);');

        self::assertSame('out', $result->output);
        self::assertSame('err', $result->error);
        self::assertSame(3, $result->exitCode);
        self::assertFalse($result->isSuccess());
    }

    #[Test]
    public function passesArgumentsWithoutAShell(): void
    {
        $arguments = ['a b', '$HOME', '>out.txt', '"quoted"', '100x100>'];

        $result = self::php('echo json_encode(array_slice($argv, 1));', $arguments);

        self::assertSame('["a b","$HOME",">out.txt","\"quoted\"","100x100>"]', $result->output);
        self::assertTrue($result->isSuccess());
    }

    #[Test]
    public function doesNotBlockOnLargeOutputOnBothStreams(): void
    {
        $result = self::php('fwrite(STDERR, str_repeat("e", 300000)); echo str_repeat("o", 300000);');

        self::assertSame(300000, strlen($result->output));
        self::assertSame(300000, strlen($result->error));
    }

    #[Test]
    public function runsWithTheGivenEnvironment(): void
    {
        $result = (new NativeProcessRunner())->run(new Command(
            [PHP_BINARY, '-r', 'echo getenv("KARLA_TEST");'],
            ['KARLA_TEST' => 'value', 'PATH' => (string) getenv('PATH'), 'SystemRoot' => (string) getenv('SystemRoot')]
        ));

        self::assertSame('value', $result->output);
    }

    /**
     * @param list<string> $arguments
     */
    private static function php(string $code, array $arguments = []): ProcessResult
    {
        return (new NativeProcessRunner())->run(new Command([PHP_BINARY, '-r', $code, '--', ...$arguments]));
    }
}
