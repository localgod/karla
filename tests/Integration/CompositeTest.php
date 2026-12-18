<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Command;
use Karla\Composite;
use Karla\Files;
use Karla\Gravity;
use Karla\Karla;
use Karla\Option;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Runs composite on the installed ImageMagick, through convert's -composite operator.
 */
#[CoversClass(Composite::class)]
#[CoversClass(Karla::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(Files::class)]
final class CompositeTest extends IntegrationTestCase
{
    #[Test]
    public function blendsTheOverlayIntoTheBaseImage(): void
    {
        // A red 40x40 square, dissolved at 50% into the bottom-right corner of the blue 100x100 demo image
        $overlay = $this->tempDir() . '/overlay.png';
        self::karla()->convert(self::fixture('demo.jpg'))
            ->resize(40, 40)
            ->raw('-fill', 'red')
            ->raw('-colorize', '100')
            ->save($overlay);
        $output = $this->tempDir() . '/out.png';

        $saved = self::karla()->composite(self::fixture('demo.jpg'), $overlay)
            ->gravity(Gravity::SouthEast)
            ->dissolve(50)
            ->save($output);

        self::assertSame($output, $saved);
        $info = self::karla()->identify($output);
        self::assertSame([100, 100], [$info->width, $info->height], 'The output should have the base image size');
        [$red, , $blue] = $this->pixel($output, 99, 99);
        self::assertEqualsWithDelta(128, $red, 20, 'The corner should be half red');
        self::assertEqualsWithDelta(128, $blue, 20, 'The corner should be half blue');
        [$red, , $blue] = $this->pixel($output, 0, 0);
        self::assertEqualsWithDelta(0, $red, 5, 'The rest should stay blue');
        self::assertEqualsWithDelta(255, $blue, 5, 'The rest should stay blue');
    }

    #[Test]
    public function offsetsTheOverlayFromItsGravity(): void
    {
        $overlay = $this->tempDir() . '/overlay.png';
        self::karla()->convert(self::fixture('demo.jpg'))
            ->resize(10, 10)
            ->raw('-fill', 'red')
            ->raw('-colorize', '100')
            ->save($overlay);
        $output = $this->tempDir() . '/out.png';

        self::karla()->composite(self::fixture('demo.jpg'), $overlay)->offset(20, 30)->save($output);

        [$red] = $this->pixel($output, 25, 35);
        self::assertGreaterThan(200, $red, 'The overlay should start 20 pixels in and 30 down');
        [$red] = $this->pixel($output, 5, 5);
        self::assertLessThan(50, $red, 'The top left corner should stay blue');
    }
}
