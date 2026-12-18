<?php

declare(strict_types=1);

namespace Karla\Tests\Unit\Program;

use Karla\Program\Composite;
use Karla\Program\ImageMagick;
use Karla\Query;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Composite is unfinished: basefile(), changefile() and outputfile() are placeholders, and getCommand() leaves out
 * options added with raw(). These tests cover what it does today.
 */
#[CoversClass(Composite::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(Query::class)]
final class CompositeTest extends TestCase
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
    public function buildsTheCompositeCommand(int $version): void
    {
        self::assertCommand($version, 'composite', '', self::karlaFor($version)->composite()->getCommand());
    }

    #[Test]
    public function placeholderMethodsReturnTheSameComposite(): void
    {
        $composite = self::karlaFor(7)->composite();

        self::assertSame($composite, $composite->basefile()->changefile()->outputfile()->raw('-gravity center'));
    }

    #[Test]
    public function cannotBeCloned(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $composite = self::karlaFor(7)->composite();
        $copy = clone $composite;
    }
}
