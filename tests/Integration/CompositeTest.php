<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Action\Dissolve;
use Karla\Action\Gravity;
use Karla\CommandBuilder;
use Karla\Program\Composite;
use Karla\Program\ImageMagick;
use Karla\Query;
use Karla\Support;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Runs composite on the installed ImageMagick, through convert's -composite operator.
 */
#[CoversClass(Composite::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
#[CoversClass(Query::class)]
#[CoversClass(Dissolve::class)]
#[CoversClass(Gravity::class)]
#[CoversClass(Support::class)]
final class CompositeTest extends IntegrationTestCase
{
    #[Test]
    public function blendsTheChangeImageIntoTheBaseImage(): void
    {
        // A red 40x40 square, dissolved at 50% into the bottom-right corner of the blue 100x100 demo image
        $change = $this->tempDir() . '/change.png';
        self::karla()->convert()
            ->input(self::fixture('demo.jpg'))
            ->resize(40, 40)
            ->raw('-fill red -colorize 100', false)
            ->output($change)
            ->execute();
        $output = $this->tempDir() . '/out.png';

        $result = self::karla()->composite()
            ->changefile($change)
            ->basefile(self::fixture('demo.jpg'))
            ->gravity('southeast')
            ->dissolve(50)
            ->outputfile($output)
            ->execute();

        self::assertSame($output, $result);
        $size = getimagesize($output);
        self::assertNotFalse($size, 'ImageMagick did not write a readable image');
        self::assertSame([100, 100], [$size[0], $size[1]], 'The output should have the base image size');
        [$red, , $blue] = $this->pixel($output, 99, 99);
        self::assertEqualsWithDelta(128, $red, 20, 'The corner should be half red');
        self::assertEqualsWithDelta(128, $blue, 20, 'The corner should be half blue');
        [$red, , $blue] = $this->pixel($output, 0, 0);
        self::assertEqualsWithDelta(0, $red, 5, 'The rest should stay blue');
        self::assertEqualsWithDelta(255, $blue, 5, 'The rest should stay blue');
    }

    #[Test]
    public function buildsGravityForTheCompositeOperator(): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::karla()->composite()
            ->changefile(self::fixture('demo.jpg'))
            ->basefile(self::fixture('demo.jpg'))
            ->gravity('center')
            ->outputfile($output)
            ->getCommand();

        $images = self::demoImage() . ' ' . self::demoImage();
        $arguments = self::imageMagickVersion() >= 7
            ? $images . ' -gravity center -composite ' . escapeshellarg($output)
            : '-gravity center ' . $images . ' -composite ' . escapeshellarg($output);
        self::assertCommand(self::imageMagickVersion(), 'convert', $arguments, $command);
    }

    #[Test]
    public function rejectsAGravityImageMagickDoesNotKnow(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::karla()->composite()->gravity('Nowhere');
    }

    /**
     * Read a pixel's 8-bit RGB values, using ImageMagick's txt: format ("x,y: (r,g,b) ...").
     *
     * @return array{int, int, int}
     */
    private function pixel(string $image, int $x, int $y): array
    {
        $text = $this->tempDir() . '/pixel.txt';
        self::karla()->convert()
            ->input($image)
            ->crop(1, 1, $x, $y)
            ->raw('-depth 8', false)
            ->output($text)
            ->execute();
        $lines = file($text, FILE_IGNORE_NEW_LINES) ?: [];

        if (preg_match('/^0,0: \(\s*(\d+),\s*(\d+),\s*(\d+)/', $lines[1] ?? '', $rgb) !== 1) {
            self::fail('Unexpected txt: output: ' . ($lines[1] ?? ''));
        }

        return [(int) $rgb[1], (int) $rgb[2], (int) $rgb[3]];
    }
}
