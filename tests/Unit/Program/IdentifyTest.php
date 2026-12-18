<?php

declare(strict_types=1);

namespace Karla\Tests\Unit\Program;

use Karla\CommandBuilder;
use Karla\Program\Identify;
use Karla\Program\ImageMagick;
use Karla\Query;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Identify::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
#[CoversClass(Query::class)]
final class IdentifyTest extends TestCase
{
    /**
     * @return iterable<string, array{int}>
     */
    public static function versions(): iterable
    {
        yield 'ImageMagick 6' => [6];
        yield 'ImageMagick 7' => [7];
    }

    #[Test]
    #[DataProvider('versions')]
    public function identifiesTheInputFile(int $version): void
    {
        $command = self::karlaFor($version)->identify()->in(self::fixture('demo.jpg'))->getCommand();

        self::assertCommand($version, 'identify', self::demoImage(), $command);
    }

    #[Test]
    #[DataProvider('versions')]
    public function addsVerboseBeforeTheInputFile(int $version): void
    {
        $command = self::karlaFor($version)->identify()->in(self::fixture('demo.jpg'))->verbose()->getCommand();

        self::assertCommand($version, 'identify', '-verbose ' . self::demoImage(), $command);
    }

    #[Test]
    public function rejectsVerboseTwice(): void
    {
        $this->expectException(\BadMethodCallException::class);

        self::karlaFor(7)->identify()->verbose()->verbose();
    }

    #[Test]
    #[DataProvider('versions')]
    public function addsRawOptions(int $version): void
    {
        $command = self::karlaFor($version)->identify()->in(self::fixture('demo.jpg'))->raw('-ping')->getCommand();

        self::assertCommand($version, 'identify', '-ping ' . self::demoImage(), $command);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'missing file' => ['/no/such/demo.jpg'];
        yield 'null byte' => ["/tmp/demo.jpg\0.png"];
    }

    #[Test]
    #[DataProvider('invalidInputs')]
    public function rejectsAnInvalidInputFile(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::karlaFor(7)->identify()->in($input);
    }

    #[Test]
    public function cannotBeCloned(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $identify = self::karlaFor(7)->identify();
        $copy = clone $identify;
    }
}
