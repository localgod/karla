<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Command;
use Karla\Exception\InvalidArgumentException;
use Karla\Exception\ProcessFailedException;
use Karla\Exception\RuntimeException;
use Karla\ImageInfo;
use Karla\Karla;
use Karla\Listing;
use Karla\Option;
use Karla\Resolution;
use Karla\ResolutionUnit;
use Karla\Resource;
use Karla\Tests\Support\FakeProcessRunner;
use Karla\Tests\TestCase;
use Karla\Tool;
use Karla\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Karla::class)]
#[CoversClass(ImageInfo::class)]
#[CoversClass(Resolution::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(ProcessFailedException::class)]
final class KarlaTest extends TestCase
{
    #[Test]
    public function rejectsAMissingFolder(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('does not exist');

        new Karla($this->tempDir() . '/missing', Version::Seven);
    }

    /**
     * @return iterable<string, array{array<string, string>, Version}>
     */
    public static function installations(): iterable
    {
        yield 'ImageMagick 7' => [['magick' => 'Version: ImageMagick 7.1.1-43 Q16'], Version::Seven];
        yield 'ImageMagick 6' => [['convert' => 'Version: ImageMagick 6.9.12-98 Q16'], Version::Six];
        yield 'magick that is not ImageMagick' => [
            ['magick' => 'something else', 'convert' => 'Version: ImageMagick 6.9.12-98'],
            Version::Six,
        ];
    }

    /**
     * @param array<string, string> $binaries Binary name => its -version output
     */
    #[Test]
    #[DataProvider('installations')]
    public function detectsTheVersion(array $binaries, Version $expected): void
    {
        $runner = $this->fakeInstallation($this->tempDir(), $binaries);

        self::assertSame($expected, (new Karla($this->tempDir(), null, $runner))->version());
    }

    #[Test]
    public function rejectsAFolderWithoutImageMagick(): void
    {
        // Such as Windows' own convert.exe, which converts disks
        $runner = $this->fakeInstallation($this->tempDir(), ['convert' => 'Converts FAT volumes to NTFS']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ImageMagick was not found');

        new Karla($this->tempDir(), null, $runner);
    }

    #[Test]
    public function detectsImageMagickOnThePath(): void
    {
        $folder = $this->tempDir() . '/bin';
        mkdir($folder);
        $runner = $this->fakeInstallation($folder, ['magick' => 'Version: ImageMagick 7.1.1-43']);
        $path = (string) getenv('PATH');
        putenv('PATH=' . $this->tempDir() . '/empty' . PATH_SEPARATOR . $folder);

        try {
            $karla = Karla::detect($runner);
        } finally {
            putenv('PATH=' . $path);
        }

        $karla->raw(Tool::Convert, '-version');

        self::assertSame(Version::Seven, $karla->version());
        self::assertSame(Version::binary($folder, 'magick'), $runner->lastCommand()->arguments[0]);
    }

    #[Test]
    public function failsWhenNoImageMagickIsOnThePath(): void
    {
        $path = (string) getenv('PATH');
        putenv('PATH=' . $this->tempDir());

        try {
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('ImageMagick was not found on PATH');

            Karla::detect(new FakeProcessRunner());
        } finally {
            putenv('PATH=' . $path);
        }
    }

    #[Test]
    public function identifiesAnImage(): void
    {
        $runner = (new FakeProcessRunner())->answer('-format', "100|80|JPEG|8|sRGB|72|72|Undefined\n");

        $info = self::karlaFor(Version::Seven, $runner)->identify(self::fixture('demo.jpg'));

        self::assertEquals(new ImageInfo(self::fixture('demo.jpg'), 100, 80, 'JPEG', 8, 'sRGB', null), $info);
        self::assertArguments(
            Version::Seven,
            Tool::Identify,
            ['-ping', '-format', '%w|%h|%m|%z|%[colorspace]|%x|%y|%U', self::fixture('demo.jpg') . '[0]'],
            $runner->lastCommand()
        );
    }

    #[Test]
    public function readsTheResolutionAndItsUnit(): void
    {
        $runner = (new FakeProcessRunner())->answer('-format', '100|100|PNG|8|sRGB|118.11|118.11|PixelsPerCentimeter');

        $resolution = self::karlaFor(Version::Six, $runner)->identify(self::fixture('demo.jpg'))->resolution;

        self::assertEquals(new Resolution(118.11, 118.11, ResolutionUnit::PixelsPerCentimeter), $resolution);
    }

    #[Test]
    public function identifiesWithAnExplicitFormat(): void
    {
        $runner = (new FakeProcessRunner())->answer('-format', '1|1|JPEG|8|sRGB|72|72|Undefined');

        self::karlaFor(Version::Seven, $runner)->identify(self::fixture('demo.jpg'), 'jpeg');

        self::assertContains('jpeg:' . self::fixture('demo.jpg') . '[0]', $runner->lastCommand()->arguments);
    }

    #[Test]
    public function rejectsUnexpectedIdentifyOutput(): void
    {
        $runner = (new FakeProcessRunner())->answer('-format', 'garbage');

        $this->expectException(RuntimeException::class);

        self::karlaFor(Version::Seven, $runner)->identify(self::fixture('demo.jpg'));
    }

    #[Test]
    public function readsAListOnceAndIgnoresCase(): void
    {
        $runner = (new FakeProcessRunner())->answer('-list', "sRGB\nGray\n  CMYK  \n");
        $karla = self::karlaFor(Version::Seven, $runner);

        self::assertTrue($karla->supports(Listing::Colorspace, 'srgb'));
        self::assertTrue($karla->supports(Listing::Colorspace, ' CMYK'));
        self::assertFalse($karla->supports(Listing::Colorspace, 'brg'));
        self::assertCount(1, $runner->commands);
        self::assertArguments(Version::Seven, Tool::Convert, ['-list', 'colorspace'], $runner->lastCommand());
    }

    #[Test]
    public function readsFormatNamesFromTheFormatList(): void
    {
        $list = "   Format  Mode  Description\n------\n"
            . "      JPEG* JPEG      rw-   Joint Photographic\n"
            . "       PNG* PNG       rw+\n";
        $karla = self::karlaFor(Version::Six, (new FakeProcessRunner())->answer('-list', $list));

        self::assertTrue($karla->supports(Listing::Format, 'png'));
        self::assertTrue($karla->supports(Listing::Format, 'JPEG'));
        self::assertFalse($karla->supports(Listing::Format, 'heic'));
    }

    #[Test]
    public function addsLimitsToACopy(): void
    {
        $runner = new FakeProcessRunner();
        $karla = self::karlaFor(Version::Seven, $runner);

        $limited = $karla->withLimit(Resource::Memory, '256MiB')->withLimit(Resource::Time, '30');
        $limited->raw(Tool::Convert, '-version');
        $karla->raw(Tool::Convert, '-version');

        self::assertNotSame($karla, $limited);
        self::assertArguments(
            Version::Seven,
            Tool::Convert,
            ['-limit', 'memory', '256MiB', '-limit', 'time', '30', '-version'],
            $runner->commands[0]
        );
        self::assertArguments(Version::Seven, Tool::Convert, ['-version'], $runner->commands[1]);
    }

    #[Test]
    public function rejectsALimitThatIsNotAnAmount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        self::karlaFor(Version::Seven)->withLimit(Resource::Memory, '1; rm -rf /');
    }

    #[Test]
    public function putsTheBinPathFirstOnThePath(): void
    {
        $runner = new FakeProcessRunner();

        self::karlaFor(Version::Seven, $runner)->raw(Tool::Convert, '-version');

        $environment = $runner->lastCommand()->environment;
        $path = $environment['PATH'] ?? $environment['Path'] ?? '';
        self::assertStringStartsWith(self::BIN_PATH . PATH_SEPARATOR, $path);
    }

    #[Test]
    public function throwsWithImageMagicksErrorWhenACommandFails(): void
    {
        $runner = (new FakeProcessRunner())->answer('-bogus', '', "unrecognized option `-bogus'", 1);

        try {
            self::karlaFor(Version::Seven, $runner)->raw(Tool::Convert, '-bogus');
            self::fail('No exception');
        } catch (ProcessFailedException $exception) {
            $expected = "ImageMagick failed (exit code 1): unrecognized option `-bogus'";
            self::assertSame($expected, $exception->getMessage());
            self::assertSame(1, $exception->result->exitCode);
            self::assertSame($runner->lastCommand(), $exception->command);
        }
    }

    #[Test]
    public function rejectsMissingInputImages(): void
    {
        $karla = self::karlaFor(Version::Seven);

        $this->expectException(InvalidArgumentException::class);

        $karla->composite(self::fixture('demo.jpg'), '/no/such/overlay.png');
    }

    /**
     * Create empty binaries in a folder and a runner that answers their -version.
     *
     * @param array<string, string> $binaries Binary name => its -version output
     */
    private function fakeInstallation(string $folder, array $binaries): FakeProcessRunner
    {
        $runner = new FakeProcessRunner();
        foreach ($binaries as $name => $output) {
            $binary = Version::binary($folder, $name);
            touch($binary);
            $runner->answer($binary, $output);
        }

        return $runner;
    }
}
