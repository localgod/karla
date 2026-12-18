<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Exception;
use Karla\Karla;
use Karla\Program\Convert;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Every exception Karla throws implements Exception\ExceptionInterface and extends the SPL exception it replaced, so
 * existing catch blocks keep working.
 */
#[CoversNamespace('Karla\\Exception')]
#[CoversClass(Karla::class)]
#[CoversClass(Convert::class)]
final class ExceptionTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<Exception\ExceptionInterface>, class-string<\Throwable>}>
     */
    public static function exceptions(): iterable
    {
        yield 'invalid argument' => [Exception\InvalidArgumentException::class, \InvalidArgumentException::class];
        yield 'bad method call' => [Exception\BadMethodCallException::class, \BadMethodCallException::class];
        yield 'runtime' => [Exception\RuntimeException::class, \RuntimeException::class];
        yield 'logic' => [Exception\LogicException::class, \LogicException::class];
        yield 'range' => [Exception\RangeException::class, \RangeException::class];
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

    /**
     * @return iterable<string, array{\Closure(): mixed}>
     */
    public static function failures(): iterable
    {
        $convert = static fn (): Convert => self::karlaFor(7)->convert()->input(self::fixture('demo.jpg'));

        yield 'missing bin path' => [static fn () => new Karla('/no/such/folder/')];
        yield 'missing input' => [static fn () => self::karlaFor(7)->convert()->input('/no/such/image.jpg')];
        yield 'option twice' => [static fn () => $convert()->flip()->flip()];
        yield 'no output file' => [static fn () => $convert()->getCommand()];
        yield 'profile path and name' => [static fn () => $convert()->profile(self::fixture('demo.jpg'), 'sRGB.icc')];
        yield 'quality above 100' => [static fn () => $convert()->quality(101)];
    }

    /**
     * @param \Closure(): mixed $failure
     */
    #[Test]
    #[DataProvider('failures')]
    public function canBeCaughtAsKarlaExceptions(\Closure $failure): void
    {
        $this->expectException(Exception\ExceptionInterface::class);

        $failure();
    }
}
