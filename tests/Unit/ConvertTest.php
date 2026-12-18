<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Command;
use Karla\Convert;
use Karla\Exception\InvalidArgumentException;
use Karla\Exception\ProcessFailedException;
use Karla\Files;
use Karla\Gravity;
use Karla\ImageType;
use Karla\Karla;
use Karla\Option;
use Karla\ResizeMode;
use Karla\Tests\Support\FakeProcessRunner;
use Karla\Tests\TestCase;
use Karla\Tool;
use Karla\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Commands built by Convert, without running ImageMagick.
 */
#[CoversClass(Convert::class)]
#[CoversClass(Karla::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(Files::class)]
final class ConvertTest extends TestCase
{
    /**
     * Operations and the arguments they add after the input.
     *
     * @return iterable<string, array{\Closure(Convert): Convert, list<string>}>
     */
    public static function operations(): iterable
    {
        yield 'nothing' => [static fn (Convert $c) => $c, []];
        yield 'resize to fit' => [static fn (Convert $c) => $c->resize(100, 80), ['-resize', '100x80>']];
        yield 'resize width only' => [static fn (Convert $c) => $c->resize(100), ['-resize', '100>']];
        yield 'resize height only' => [static fn (Convert $c) => $c->resize(null, 80), ['-resize', 'x80>']];
        yield 'resize to fill' => [
            static fn (Convert $c) => $c->resize(100, 100, ResizeMode::Fill),
            ['-resize', '100x100^>'],
        ];
        yield 'stretch and enlarge' => [
            static fn (Convert $c) => $c->resize(100, 100, ResizeMode::Stretch, true),
            ['-resize', '100x100!'],
        ];
        yield 'crop' => [static fn (Convert $c) => $c->crop(100, 80), ['-crop', '100x80+0+0', '+repage']];
        yield 'crop with offset' => [
            static fn (Convert $c) => $c->crop(10, 10, 5, -5),
            ['-crop', '10x10+5-5', '+repage'],
        ];
        yield 'rotate' => [static fn (Convert $c) => $c->rotate(-45), ['-rotate', '-45']];
        yield 'rotate with background' => [
            static fn (Convert $c) => $c->rotate(12.5, 'gray'),
            ['-background', 'gray', '-rotate', '12.5'],
        ];
        yield 'flip' => [static fn (Convert $c) => $c->flip(), ['-flip']];
        yield 'flop' => [static fn (Convert $c) => $c->flop(), ['-flop']];
        yield 'flatten' => [static fn (Convert $c) => $c->flatten(), ['-flatten']];
        yield 'strip' => [static fn (Convert $c) => $c->strip(), ['-strip']];
        yield 'background' => [static fn (Convert $c) => $c->background('#ff0000'), ['-background', '#ff0000']];
        yield 'border colour' => [static fn (Convert $c) => $c->borderColor('white'), ['-bordercolor', 'white']];
        yield 'gravity' => [static fn (Convert $c) => $c->gravity(Gravity::SouthEast), ['-gravity', 'SouthEast']];
        yield 'quality' => [static fn (Convert $c) => $c->quality(85), ['-quality', '85']];
        yield 'sepia' => [static fn (Convert $c) => $c->sepia(), ['-sepia-tone', '80%']];
        yield 'polaroid' => [static fn (Convert $c) => $c->polaroid(10), ['-polaroid', '10']];
        yield 'type' => [static fn (Convert $c) => $c->type(ImageType::Grayscale), ['-type', 'Grayscale']];
        yield 'density' => [static fn (Convert $c) => $c->density(300), ['-density', '300x300']];
        yield 'resample' => [static fn (Convert $c) => $c->resample(72, 36), ['-resample', '72x36']];
        yield 'remove profile' => [static fn (Convert $c) => $c->removeProfile('exif'), ['+profile', 'exif']];
        yield 'add profile' => [
            static fn (Convert $c) => $c->addProfile(self::fixture('sRGB_Color_Space_Profile.icm')),
            ['-profile', self::fixture('sRGB_Color_Space_Profile.icm')],
        ];
        yield 'raw' => [static fn (Convert $c) => $c->raw('-vignette', '5x65000'), ['-vignette', '5x65000']];
        yield 'settings and operations in call order' => [
            static fn (Convert $c) => $c->gravity(Gravity::Center)->crop(10, 10)->gravity(Gravity::North)->crop(5, 5),
            ['-gravity', 'Center', '-crop', '10x10+0+0', '+repage', '-gravity', 'North', '-crop', '5x5+0+0', '+repage'],
        ];
        yield 'repeated operations' => [
            static fn (Convert $c) => $c->resize(200)->sepia()->resize(100),
            ['-resize', '200>', '-sepia-tone', '80%', '-resize', '100>'],
        ];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     * @param list<string> $arguments
     */
    #[Test]
    #[DataProvider('operations')]
    public function addsTheOperationAfterTheInput(\Closure $operation, array $arguments): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = $operation(self::karlaFor(Version::Seven)->convert(self::fixture('demo.jpg')))->command($output);

        $expected = [self::fixture('demo.jpg'), ...$arguments, $output];
        self::assertArguments(Version::Seven, Tool::Convert, $expected, $command);
    }

    /**
     * @return iterable<string, array{Version}>
     */
    public static function versions(): iterable
    {
        yield 'ImageMagick 6' => [Version::Six];
        yield 'ImageMagick 7' => [Version::Seven];
    }

    #[Test]
    #[DataProvider('versions')]
    public function usesTheSameArgumentOrderOnBothVersions(Version $version): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::karlaFor($version)->convert(self::fixture('demo.jpg'))
            ->readDensity(300)
            ->flip()
            ->command($output);

        self::assertArguments(
            $version,
            Tool::Convert,
            ['-density', '300x300', self::fixture('demo.jpg'), '-flip', $output],
            $command
        );
    }

    #[Test]
    public function putsReadSettingsBeforeTheInput(): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::karlaFor(Version::Seven)->convert(self::fixture('demo.jpg'))
            ->flip()
            ->readSize(640, 480)
            ->readDensity(150, 75)
            ->command($output);

        self::assertArguments(
            Version::Seven,
            Tool::Convert,
            ['-size', '640x480', '-density', '150x75', self::fixture('demo.jpg'), '-flip', $output],
            $command
        );
    }

    #[Test]
    public function returnsANewEditForEveryChange(): void
    {
        $output = $this->tempDir() . '/out.png';
        $resized = self::karlaFor(Version::Seven)->convert(self::fixture('demo.jpg'))->resize(50);

        $flipped = $resized->flip();
        $flopped = $resized->flop();

        self::assertNotContains('-flip', $resized->command($output)->arguments);
        self::assertContains('-flip', $flipped->command($output)->arguments);
        self::assertNotContains('-flip', $flopped->command($output)->arguments);
    }

    #[Test]
    public function pinsTheInputAndOutputFormat(): void
    {
        $output = $this->tempDir() . '/out.dat';

        $command = self::karlaFor(Version::Seven)->convert(self::fixture('demo.jpg'), 'jpeg')->command($output, 'png');

        self::assertArguments(
            Version::Seven,
            Tool::Convert,
            ['jpeg:' . self::fixture('demo.jpg'), 'png:' . $output],
            $command
        );
    }

    /**
     * @return iterable<string, array{\Closure(Convert): Convert}>
     */
    public static function invalidArguments(): iterable
    {
        yield 'resize without a size' => [static fn (Convert $c) => $c->resize(null)];
        yield 'resize to zero' => [static fn (Convert $c) => $c->resize(0, 10)];
        yield 'crop to a negative size' => [static fn (Convert $c) => $c->crop(-1, 10)];
        yield 'quality 0' => [static fn (Convert $c) => $c->quality(0)];
        yield 'quality above 100' => [static fn (Convert $c) => $c->quality(101)];
        yield 'sepia above 100' => [static fn (Convert $c) => $c->sepia(101)];
        yield 'polaroid beyond a full turn' => [static fn (Convert $c) => $c->polaroid(361)];
        yield 'zero density' => [static fn (Convert $c) => $c->density(0)];
        yield 'negative resample' => [static fn (Convert $c) => $c->resample(72, -1)];
        yield 'read size of zero' => [static fn (Convert $c) => $c->readSize(0, 10)];
        yield 'missing profile' => [static fn (Convert $c) => $c->addProfile('/no/such/profile.icc')];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('invalidArguments')]
    public function rejectsInvalidArguments(\Closure $operation): void
    {
        $this->expectException(InvalidArgumentException::class);

        $operation(self::karlaFor(Version::Seven)->convert(self::fixture('demo.jpg')));
    }

    /**
     * @return iterable<string, array{\Closure(Convert, string): Convert, string, list<string>}>
     */
    public static function listedNames(): iterable
    {
        yield 'colorspace' => [
            static fn (Convert $c, string $name) => $c->colorspace($name),
            'Gray',
            ['-colorspace', 'Gray'],
        ];
        yield 'layers' => [static fn (Convert $c, string $name) => $c->layers($name), 'merge', ['-layers', 'merge']];
    }

    /**
     * @param \Closure(Convert, string): Convert $operation
     * @param list<string> $arguments
     */
    #[Test]
    #[DataProvider('listedNames')]
    public function checksNamesAgainstImageMagicksLists(\Closure $operation, string $name, array $arguments): void
    {
        $runner = (new FakeProcessRunner())->answer('-list', "gray\nmerge\n");
        $convert = self::karlaFor(Version::Seven, $runner)->convert(self::fixture('demo.jpg'));
        $output = $this->tempDir() . '/out.png';

        $command = $operation($convert, $name)->command($output);

        $expected = [self::fixture('demo.jpg'), ...$arguments, $output];
        self::assertArguments(Version::Seven, Tool::Convert, $expected, $command);
    }

    /**
     * @param \Closure(Convert, string): Convert $operation
     * @param list<string> $arguments
     */
    #[Test]
    #[DataProvider('listedNames')]
    public function rejectsNamesImageMagickDoesNotKnow(\Closure $operation, string $name, array $arguments): void
    {
        $runner = (new FakeProcessRunner())->answer('-list', "gray\nmerge\n");

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ImageMagick has no');

        $operation(self::karlaFor(Version::Seven, $runner)->convert(self::fixture('demo.jpg')), 'christmas');
    }

    #[Test]
    public function savesAndReturnsTheOutputPath(): void
    {
        $runner = new FakeProcessRunner();
        $output = $this->tempDir() . '/out.png';

        $saved = self::karlaFor(Version::Seven, $runner)->convert(self::fixture('demo.jpg'))->flip()->save($output);

        self::assertSame($output, $saved);
        $expected = [self::fixture('demo.jpg'), '-flip', $output];
        self::assertArguments(Version::Seven, Tool::Convert, $expected, $runner->lastCommand());
    }

    #[Test]
    public function throwsWhenImageMagickFails(): void
    {
        $runner = (new FakeProcessRunner())->answer('-flip', '', 'no decode delegate', 1);

        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage('no decode delegate');

        self::karlaFor(Version::Seven, $runner)
            ->convert(self::fixture('demo.jpg'))
            ->flip()
            ->save($this->tempDir() . '/out.png');
    }

    #[Test]
    public function rejectsAMissingInput(): void
    {
        $this->expectException(InvalidArgumentException::class);

        self::karlaFor(Version::Seven)->convert('/no/such/image.jpg');
    }

    #[Test]
    public function rejectsAMissingOutputFolder(): void
    {
        $this->expectException(InvalidArgumentException::class);

        self::karlaFor(Version::Seven)->convert(self::fixture('demo.jpg'))->command('/no/such/folder/out.png');
    }
}
