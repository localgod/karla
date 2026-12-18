<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Program;
use Karla\Support;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Looks names up in the installed ImageMagick's lists (convert -list gravity, ...).
 */
#[CoversClass(Support::class)]
final class SupportTest extends IntegrationTestCase
{
    /**
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function lookups(): iterable
    {
        foreach (['center', 'Center', 'NORTH', 'south', 'east', 'west', 'northeast', 'southwest'] as $gravity) {
            yield 'gravity ' . $gravity => ['gravity', 'convert', $gravity, true];
        }
        foreach (['topleft', 'notarealplace'] as $gravity) {
            yield 'unknown gravity ' . $gravity => ['gravity', 'convert', $gravity, false];
        }
        yield 'gravity with composite' => ['gravity', 'composite', 'center', true];

        foreach (['Grayscale', 'grayscale', 'TrueColor'] as $type) {
            yield 'type ' . $type => ['imageTypes', 'convert', $type, true];
        }
        yield 'unknown type' => ['imageTypes', 'convert', 'NotARealImageType', false];
        yield 'type with identify' => ['imageTypes', 'identify', 'Grayscale', true];

        foreach (['sRGB', 'srgb', 'RGB', 'Gray', 'GRAY', 'CMYK'] as $colorspace) {
            yield 'colorspace ' . $colorspace => ['colorSpace', 'convert', $colorspace, true];
        }
        yield 'unknown colorspace' => ['colorSpace', 'convert', 'NotARealColorSpace', false];
        yield 'colorspace with identify' => ['colorSpace', 'identify', 'sRGB', true];

        foreach (['flatten', 'Flatten', 'merge', 'coalesce'] as $method) {
            yield 'layer method ' . $method => ['layerMethod', 'convert', $method, true];
        }
        yield 'unknown layer method' => ['layerMethod', 'convert', 'NotARealMethod', false];
        yield 'layer method with identify' => ['layerMethod', 'identify', 'flatten', true];

        foreach (['JPEG', 'jpeg', 'PNG', 'gif'] as $format) {
            yield 'format ' . $format => ['supportedFormat', 'convert', $format, true];
        }
        yield 'unknown format' => ['supportedFormat', 'convert', 'NOTAFORMAT', false];
        yield 'format with identify' => ['supportedFormat', 'identify', 'png', true];
    }

    #[Test]
    #[DataProvider('lookups')]
    public function findsNamesInImageMagicksLists(string $lookup, string $program, string $name, bool $known): void
    {
        $karla = self::karla();
        $instance = match ($program) {
            'convert' => $karla->convert(),
            'identify' => $karla->identify(),
            'composite' => $karla->composite(),
            default => throw new \LogicException('Unknown program: ' . $program),
        };
        $check = [Support::class, $lookup];
        self::assertIsCallable($check);

        self::assertSame($known, $check($instance, $name));
    }
}
