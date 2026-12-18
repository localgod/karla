<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Exception;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Every exception Karla throws implements Exception\ExceptionInterface and extends an SPL exception.
 */
#[CoversClass(Exception\InvalidArgumentException::class)]
#[CoversClass(Exception\RuntimeException::class)]
#[CoversClass(Exception\ProcessFailedException::class)]
final class ExceptionTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<Exception\ExceptionInterface>, class-string<\Throwable>}>
     */
    public static function exceptions(): iterable
    {
        yield 'invalid argument' => [Exception\InvalidArgumentException::class, \InvalidArgumentException::class];
        yield 'runtime' => [Exception\RuntimeException::class, \RuntimeException::class];
        yield 'process failed' => [Exception\ProcessFailedException::class, \RuntimeException::class];
    }

    /**
     * @param class-string<Exception\ExceptionInterface> $exception
     * @param class-string<\Throwable> $spl
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function extendsTheSplExceptionAndImplementsTheInterface(string $exception, string $spl): void
    {
        self::assertTrue(is_subclass_of($exception, $spl));
        self::assertTrue(is_subclass_of($exception, Exception\ExceptionInterface::class));
    }
}
