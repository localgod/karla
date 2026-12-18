<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Query;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Query::class)]
final class QueryTest extends TestCase
{
    #[Test]
    public function keepsInputAndOutputOptionsSeparateAndInOrder(): void
    {
        $query = new Query();
        $query->setInputOption('-density 300');
        $query->setInputOption('-flip');
        $query->setOutputOption('-quality 90');

        self::assertSame(['-density 300', '-flip'], $query->getInputOptions());
        self::assertSame(['-quality 90'], $query->getOutputOptions());
    }

    #[Test]
    public function ignoresEmptyOptions(): void
    {
        $query = new Query();
        $query->setInputOption('');
        $query->setOutputOption('');

        self::assertSame([], $query->getInputOptions());
        self::assertSame([], $query->getOutputOptions());
    }

    #[Test]
    public function resetRemovesAllOptions(): void
    {
        $query = new Query();
        $query->setInputOption('-resize 100x100');
        $query->setOutputOption('-flip');

        $query->reset();

        self::assertSame([], $query->getInputOptions());
        self::assertSame([], $query->getOutputOptions());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function lookups(): iterable
    {
        yield 'flag' => ['-resize', true];
        yield 'flag without dash' => ['resize', true];
        yield 'surrounding spaces' => [' resize ', true];
        yield 'flag with plus' => ['profile', true];
        yield 'other flag' => ['-crop', false];
        yield 'value' => ['100x100', false];
        yield 'part of a flag' => ['size', false];
        yield 'part of a value' => ['icc', false];
    }

    #[Test]
    #[DataProvider('lookups')]
    public function findsAnOptionByItsWholeFlag(string $lookup, bool $found): void
    {
        $options = [' -resize "100x100>" ', '-quality 90', ' +profile icc '];

        self::assertSame($found, (new Query())->isOptionSet($lookup, $options));
    }

    #[Test]
    public function findsNothingInAnEmptyList(): void
    {
        self::assertFalse((new Query())->isOptionSet('-resize', []));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function argumentTypes(): iterable
    {
        yield 'input' => [Query::ARGUMENT_TYPE_INPUT, "'resize()' can only be called once as in input argument"];
        yield 'output' => [Query::ARGUMENT_TYPE_OUTPUT, "'resize()' can only be called once as in output argument"];
    }

    #[Test]
    #[DataProvider('argumentTypes')]
    public function notWithRejectsAnOptionThatIsAlreadySet(int $type, string $message): void
    {
        $query = new Query();
        $type === Query::ARGUMENT_TYPE_INPUT
            ? $query->setInputOption('-resize 100x100')
            : $query->setOutputOption('-resize 100x100');

        $this->expectException(\BadMethodCallException::class);
        $this->expectExceptionMessage($message);

        $query->notWith('resize', $type);
    }

    #[Test]
    public function notWithOnlyChecksTheGivenArgumentType(): void
    {
        $query = new Query();
        $query->setInputOption('-resize 100x100');

        $query->notWith('resize', Query::ARGUMENT_TYPE_OUTPUT);
        $query->notWith('crop', Query::ARGUMENT_TYPE_INPUT);

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function optionLists(): iterable
    {
        yield 'joined with spaces' => [['-resize 100x100', '-quality 90'], '-resize 100x100 -quality 90'];
        yield 'empty options dropped' => [['-flip', '', '-flop', ''], '-flip -flop'];
        yield 'trimmed' => [[' -flip '], '-flip'];
        yield 'only empty options' => [['', ''], ''];
        yield 'no options' => [[], ''];
    }

    /**
     * @param list<string> $options
     */
    #[Test]
    #[DataProvider('optionLists')]
    public function prepareOptionsJoinsTheOptions(array $options, string $expected): void
    {
        self::assertSame($expected, (new Query())->prepareOptions($options));
    }
}
