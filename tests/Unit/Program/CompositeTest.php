<?php

declare(strict_types=1);

namespace Karla\Tests\Unit\Program;

use Karla\Action\Dissolve;
use Karla\CommandBuilder;
use Karla\Program\Composite;
use Karla\Program\ImageMagick;
use Karla\Query;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Commands built by Composite, for ImageMagick 6 and 7, without running ImageMagick. Composite uses convert's
 * -composite operator, as "magick composite" swaps its images since ImageMagick 7.1.2-37.
 *
 * gravity() validates names against ImageMagick, so it's tested in Integration\CompositeTest.
 */
#[CoversClass(Composite::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
#[CoversClass(Query::class)]
#[CoversClass(Dissolve::class)]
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
    public function composesTheBaseAndChangeImagesWithConvert(int $version): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::composite($version)->outputfile($output)->getCommand();

        self::assertCommand($version, 'convert', self::images() . ' -composite ' . escapeshellarg($output), $command);
    }

    #[Test]
    #[DataProvider('versions')]
    public function addsOptionsForTheCompositeOperator(int $version): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::composite($version)->dissolve(50)->raw('-geometry +10+10')->outputfile($output)->getCommand();

        // ImageMagick 6 takes settings before the images; ImageMagick 7 applies them in order, after the images
        $options = '-compose dissolve -define compose:args=50 -geometry +10+10';
        $arguments = $version >= 7
            ? self::images() . ' ' . $options . ' -composite ' . escapeshellarg($output)
            : $options . ' ' . self::images() . ' -composite ' . escapeshellarg($output);
        self::assertCommand($version, 'convert', $arguments, $command);
    }

    /**
     * @return iterable<string, array{\Closure(Composite): Composite, string}>
     */
    public static function missingImages(): iterable
    {
        yield 'change image' => [static fn (Composite $c) => $c->basefile(self::fixture('demo.jpg')), 'change'];
        yield 'base image' => [static fn (Composite $c) => $c->changefile(self::fixture('demo.jpg')), 'base'];
    }

    /**
     * @param \Closure(Composite): Composite $images
     */
    #[Test]
    #[DataProvider('missingImages')]
    public function needsBothInputImages(\Closure $images, string $missing): void
    {
        $composite = $images(self::karlaFor(7)->composite())->outputfile($this->tempDir() . '/out.png');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('without a ' . $missing . ' image');

        $composite->getCommand();
    }

    #[Test]
    public function needsAnOutputImage(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('without a output image');

        self::composite(7)->getCommand();
    }

    /**
     * @return iterable<string, array{\Closure(Composite): Composite}>
     */
    public static function invalidFiles(): iterable
    {
        yield 'missing base image' => [static fn (Composite $c) => $c->basefile('/no/such/base.jpg')];
        yield 'missing change image' => [static fn (Composite $c) => $c->changefile('/no/such/change.png')];
        yield 'null byte in base image' => [static fn (Composite $c) => $c->basefile(self::fixture('demo.jpg') . "\0")];
        yield 'null byte in output' => [static fn (Composite $c) => $c->outputfile("/tmp/out.png\0.sh")];
        yield 'missing output folder' => [static fn (Composite $c) => $c->outputfile('/no/such/folder/out.png')];
    }

    /**
     * @param \Closure(Composite): Composite $file
     */
    #[Test]
    #[DataProvider('invalidFiles')]
    public function rejectsInvalidFiles(\Closure $file): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $file(self::karlaFor(7)->composite());
    }

    #[Test]
    public function rejectsAReadOnlyOutputFolder(): void
    {
        $folder = $this->tempDir() . '/read-only';
        mkdir($folder);
        chmod($folder, 0555);
        if (is_writable($folder)) {
            self::markTestSkipped('Permissions are not enforced here (Windows or running as root).');
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('is not writable');

        self::karlaFor(7)->composite()->outputfile($folder . '/out.png');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidPercentages(): iterable
    {
        yield 'below 0' => [-1];
        yield 'above 100' => [101];
    }

    #[Test]
    #[DataProvider('invalidPercentages')]
    public function rejectsADissolvePercentageOutside0To100(int $percent): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::karlaFor(7)->composite()->dissolve($percent);
    }

    #[Test]
    public function rejectsDissolveTwice(): void
    {
        $this->expectException(\BadMethodCallException::class);

        self::karlaFor(7)->composite()->dissolve(50)->dissolve(60);
    }

    #[Test]
    public function cannotBeCloned(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $composite = self::karlaFor(7)->composite();
        $copy = clone $composite;
    }

    private static function composite(int $version): Composite
    {
        return self::karlaFor($version)->composite()
            ->changefile(self::fixture('demo.jpg'))
            ->basefile(self::fixture('demo.jpg'));
    }

    /**
     * Base image and change image, as they appear in commands.
     */
    private static function images(): string
    {
        return self::demoImage() . ' ' . self::demoImage();
    }
}
