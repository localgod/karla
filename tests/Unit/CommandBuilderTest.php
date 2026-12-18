<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\CommandBuilder;
use Karla\Platform;
use Karla\Query;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(CommandBuilder::class)]
final class CommandBuilderTest extends TestCase
{
    private const INPUT = "'/tmp/in.jpg'";
    private const OUTPUT = "'/tmp/out.png'";

    /**
     * @return iterable<string, array{int|null, string, list<string>, list<string>, string}>
     */
    public static function commands(): iterable
    {
        $in = self::INPUT;
        $out = self::OUTPUT;

        yield 'IM6 convert' => [6, 'convert', [], [], "$in $out"];
        yield 'IM6 convert keeps input options first' => [
            6,
            'convert',
            ['-flip', '-density 72x72'],
            [],
            "-flip -density 72x72 $in $out",
        ];
        yield 'IM6 convert with output options' => [6, 'convert', [], ['-quality 85'], "$in -quality 85 $out"];
        yield 'IM6 convert with both' => [
            6,
            'convert',
            ['-density 72x72'],
            ['-quality 85'],
            "-density 72x72 $in -quality 85 $out",
        ];
        yield 'IM6 identify' => [6, 'identify', [], [], $in];
        yield 'IM6 identify with an option' => [6, 'identify', ['-verbose'], [], "-verbose $in"];
        yield 'IM6 composite' => [6, 'composite', [], [], "$in $out"];
        yield 'unknown version uses IM6 binaries' => [null, 'convert', [], [], "$in $out"];

        yield 'IM7 convert' => [7, 'convert', [], [], "$in $out"];
        yield 'IM7 convert moves operators after the input' => [
            7,
            'convert',
            ['-flip', '-resize 10x10'],
            ['-quality 85'],
            "$in -flip -resize 10x10 -quality 85 $out",
        ];
        yield 'IM7 convert keeps read settings before the input' => [
            7,
            'convert',
            ['-density 300x300', '-size 10x10'],
            [],
            "-density 300x300 -size 10x10 $in $out",
        ];
        yield 'IM7 convert puts image settings before operators' => [
            7,
            'convert',
            ['-rotate "-45"', '-background gray', '-gravity center'],
            [],
            "$in -background gray -gravity center -rotate \"-45\" $out",
        ];
        yield 'IM7 identify' => [7, 'identify', ['-verbose'], [], "-verbose $in"];
        yield 'IM7 composite' => [7, 'composite', [], [], "$in $out"];
    }

    /**
     * @param list<string> $inputOptions
     * @param list<string> $outputOptions
     */
    #[Test]
    #[DataProvider('commands')]
    public function buildsTheCommandForEachImageMagickVersion(
        ?int $version,
        string $program,
        array $inputOptions,
        array $outputOptions,
        string $arguments
    ): void {
        $query = new Query();
        array_map($query->setInputOption(...), $inputOptions);
        array_map($query->setOutputOption(...), $outputOptions);
        $builder = new CommandBuilder($query, self::binPath(), Platform::getBinary($program), $version);

        $builder->setInput(self::INPUT);
        if ($program !== 'identify') {
            $builder->setOutput(self::OUTPUT);
        }

        self::assertCommand($version ?? 6, $program, $arguments, $builder->build());
    }

    #[Test]
    public function buildsOnlyTheProgramWithoutFiles(): void
    {
        $builder = new CommandBuilder(new Query(), self::binPath(), Platform::getBinary('composite'), 7);

        self::assertCommand(7, 'composite', '', $builder->build());
    }

    private static function binPath(): string
    {
        return Platform::isWindows() ? 'C:/Program Files/ImageMagick/' : 'export PATH=$PATH:/usr/bin/;';
    }
}
