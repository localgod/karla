<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Resolution;
use Karla\ResolutionUnit;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Resolution::class)]
final class ResolutionTest extends TestCase
{
    #[Test]
    public function convertsPixelsPerCentimetreToPixelsPerInch(): void
    {
        $perInch = (new Resolution(118, 59, ResolutionUnit::PixelsPerCentimeter))->inPixelsPerInch();

        self::assertEqualsWithDelta(299.72, $perInch->x, 0.001);
        self::assertEqualsWithDelta(149.86, $perInch->y, 0.001);
        self::assertSame(ResolutionUnit::PixelsPerInch, $perInch->unit);
    }

    #[Test]
    public function keepsPixelsPerInch(): void
    {
        $resolution = new Resolution(300, 300, ResolutionUnit::PixelsPerInch);

        self::assertSame($resolution, $resolution->inPixelsPerInch());
    }
}
