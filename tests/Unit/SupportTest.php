<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Program;
use Karla\Support;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Support checks the program type before asking ImageMagick; the lookups themselves are in Integration\SupportTest.
 */
#[CoversClass(Support::class)]
final class SupportTest extends TestCase
{
    /**
     * @return iterable<string, array{\Closure(): bool}>
     */
    public static function lookupsForTheWrongProgram(): iterable
    {
        $identify = static fn (): Program => self::karlaFor(7)->identify();
        $composite = static fn (): Program => self::karlaFor(7)->composite();

        yield 'gravity with identify' => [static fn () => Support::gravity($identify(), 'center')];
        yield 'image type with composite' => [static fn () => Support::imageTypes($composite(), 'Grayscale')];
        yield 'colorspace with composite' => [static fn () => Support::colorSpace($composite(), 'sRGB')];
        yield 'layer method with composite' => [static fn () => Support::layerMethod($composite(), 'flatten')];
        yield 'format with composite' => [static fn () => Support::supportedFormat($composite(), 'png')];
    }

    /**
     * @param \Closure(): bool $lookup
     */
    #[Test]
    #[DataProvider('lookupsForTheWrongProgram')]
    public function rejectsProgramsThatCanNotListTheValues(\Closure $lookup): void
    {
        $this->expectException(\BadMethodCallException::class);
        $this->expectExceptionMessage('This method can not be used in this context');

        $lookup();
    }
}
