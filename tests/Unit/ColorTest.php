<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Color;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Color::class)]
final class ColorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function hexColors(): iterable
    {
        foreach (['#fff', '#000', '#abc', '#ABC', '#123', '#ffffff', '#aB12Cd', 'fff', 'abc123'] as $color) {
            yield $color => [$color, true];
        }
        foreach (['#gggggg', '#12345', '#1234567', 'purple', 'rgb(255,0,0)', '', '#', '##fff'] as $color) {
            yield 'invalid ' . $color => [$color, false];
        }
    }

    #[Test]
    #[DataProvider('hexColors')]
    public function recognisesHexColors(string $color, bool $valid): void
    {
        self::assertSame($valid, Color::validHexColor($color));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function colorNames(): iterable
    {
        $names = ['aqua', 'black', 'blue', 'fuchsia', 'gray', 'green', 'lime', 'maroon', 'navy', 'olive', 'orange',
            'purple', 'red', 'silver', 'teal', 'white', 'yellow'];
        foreach ($names as $color) {
            yield $color => [$color, true];
        }
        foreach (['redd', 'blu', 'pink', 'brown', '#fff', 'rgb(255,0,0)', '', '123', 'notacolor'] as $color) {
            yield 'invalid ' . $color => [$color, false];
        }
    }

    #[Test]
    #[DataProvider('colorNames')]
    public function recognisesTheSeventeenCssColorNames(string $color, bool $valid): void
    {
        self::assertSame($valid, Color::validColorName($color));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function rgbColors(): iterable
    {
        $valid = ['rgb(255,0,0)', 'rgb(0,0,0)', 'rgb(255,255,255)', 'rgb(255, 0, 0)', 'rgb( 255, 0, 0 )',
            'rgb(  255  ,  0  ,  0  )', 'rgb(100%,0%,0%)', 'rgb(25%, 75%, 100%)'];
        foreach ($valid as $color) {
            yield $color => [$color, true];
        }
        $invalid = ['rgb(256,0,0)', 'rgb(255,0,256)', 'rgb(-1,0,0)', 'rgb(255,0)', 'rgb(255,0,0,0)',
            'rgb(101%,0%,0%)', 'rgb(255)', '255,0,0', '#fff', 'red', ''];
        foreach ($invalid as $color) {
            yield 'invalid ' . $color => [$color, false];
        }
    }

    #[Test]
    #[DataProvider('rgbColors')]
    public function recognisesRgbColors(string $color, bool $valid): void
    {
        self::assertSame($valid, Color::validRgbColor($color));
    }
}
