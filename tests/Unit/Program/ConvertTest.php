<?php

declare(strict_types=1);

namespace Karla\Tests\Unit\Program;

use Karla\Action;
use Karla\CommandBuilder;
use Karla\Program\Convert;
use Karla\Program\ImageMagick;
use Karla\Query;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;

/**
 * Commands built by Convert, for ImageMagick 6 and 7, without running ImageMagick.
 *
 * Operations that validate names against ImageMagick (gravity, type, colorspace, layers) are tested in
 * Integration\ConvertTest.
 */
#[CoversClass(Convert::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
#[CoversClass(Query::class)]
#[CoversNamespace('Karla\\Action')]
final class ConvertTest extends TestCase
{
    /**
     * Operations and their arguments on ImageMagick 6 and 7; {in}, {out} and {icm} stand for the escaped files.
     *
     * @return iterable<string, array{\Closure(Convert): Convert, string, string}>
     */
    public static function operations(): iterable
    {
        yield 'no operation' => [static fn (Convert $c) => $c, '{in} {out}', '{in} {out}'];

        // Operators: before the input on ImageMagick 6, after it on ImageMagick 7
        yield 'flip' => [static fn (Convert $c) => $c->flip(), '-flip {in} {out}', '{in} -flip {out}'];
        yield 'flop' => [static fn (Convert $c) => $c->flop(), '-flop {in} {out}', '{in} -flop {out}'];
        yield 'flatten' => [static fn (Convert $c) => $c->flatten(), '-flatten {in} {out}', '{in} -flatten {out}'];
        yield 'strip' => [static fn (Convert $c) => $c->strip(), '-strip {in} {out}', '{in} -strip {out}'];
        yield 'resize' => [
            static fn (Convert $c) => $c->resize(100, 100),
            '-resize "100x100>" {in} {out}',
            '{in} -resize "100x100>" {out}',
        ];
        yield 'resize ignoring the aspect ratio' => [
            static fn (Convert $c) => $c->resize(200, 200, false),
            '-resize "200x200>!" {in} {out}',
            '{in} -resize "200x200>!" {out}',
        ];
        yield 'resize allowing enlargement' => [
            static fn (Convert $c) => $c->resize(200, 200, true, false),
            '-resize "200x200" {in} {out}',
            '{in} -resize "200x200" {out}',
        ];
        yield 'resize to fill' => [
            static fn (Convert $c) => $c->resize(100, 100, true, true, Action\Resize::ASPECT_FILL),
            '-resize "100x100^>" {in} {out}',
            '{in} -resize "100x100^>" {out}',
        ];
        yield 'resize width only' => [
            static fn (Convert $c) => $c->resize(100, null),
            '-resize "100>" {in} {out}',
            '{in} -resize "100>" {out}',
        ];
        yield 'crop' => [
            static fn (Convert $c) => $c->crop(100, 100),
            '-crop 100x100+0+0 +repage {in} {out}',
            '{in} -crop 100x100+0+0 +repage {out}',
        ];
        yield 'crop with offset' => [
            static fn (Convert $c) => $c->crop(100, 100, 10, 10),
            '-crop 100x100+10+10 +repage {in} {out}',
            '{in} -crop 100x100+10+10 +repage {out}',
        ];
        yield 'crop with negative offset' => [
            static fn (Convert $c) => $c->crop(100, 100, -10, -10),
            '-crop 100x100-10-10 +repage {in} {out}',
            '{in} -crop 100x100-10-10 +repage {out}',
        ];
        yield 'polaroid' => [
            static fn (Convert $c) => $c->polaroid(),
            '-polaroid 0 {in} {out}',
            '{in} -polaroid 0 {out}',
        ];
        yield 'raw input option' => [
            static fn (Convert $c) => $c->raw('-flip'),
            '-flip {in} {out}',
            '{in} -flip {out}',
        ];

        // Image settings: first after the input on ImageMagick 7, so the operators that follow use them
        yield 'background' => [
            static fn (Convert $c) => $c->background('red'),
            '-background red {in} {out}',
            '{in} -background red {out}',
        ];
        yield 'background in hex' => [
            static fn (Convert $c) => $c->background('#666666'),
            '-background "#666666" {in} {out}',
            '{in} -background "#666666" {out}',
        ];
        yield 'bordercolor' => [
            static fn (Convert $c) => $c->bordercolor('red'),
            '-bordercolor red {in} {out}',
            '{in} -bordercolor red {out}',
        ];
        yield 'bordercolor in hex' => [
            static fn (Convert $c) => $c->bordercolor('#666666'),
            '-bordercolor "#666666" {in} {out}',
            '{in} -bordercolor "#666666" {out}',
        ];
        yield 'bordercolor in rgb' => [
            static fn (Convert $c) => $c->bordercolor('rgb(255,255,255)'),
            '-bordercolor "rgb(255,255,255)" {in} {out}',
            '{in} -bordercolor "rgb(255,255,255)" {out}',
        ];
        yield 'quality' => [
            static fn (Convert $c) => $c->quality(80),
            '-quality 80 {in} {out}',
            '{in} -quality 80 {out}',
        ];
        yield 'rotate with background' => [
            static fn (Convert $c) => $c->rotate(-45, 'gray'),
            '-rotate "-45"  -background gray {in} {out}',
            '{in} -background gray  -rotate "-45" {out}',
        ];
        yield 'rotate with default background' => [
            static fn (Convert $c) => $c->rotate(45),
            '-rotate "45"  -background "#ffffff" {in} {out}',
            '{in} -background "#ffffff"  -rotate "45" {out}',
        ];

        // Read settings: before the input on both versions, as they control how the input is read
        yield 'size' => [
            static fn (Convert $c) => $c->size(200, 200),
            '-size 200x200 {in} {out}',
            '-size 200x200 {in} {out}',
        ];
        yield 'density for reading' => [
            static fn (Convert $c) => $c->density(72, 72, false),
            '-density 72x72 {in} {out}',
            '-density 72x72 {in} {out}',
        ];
        yield 'resample' => [
            static fn (Convert $c) => $c->resample(200, 200, 72, 72),
            '-density 72x72  -resample "200x200" {in} {out}',
            '-density 72x72 {in} -resample "200x200" {out}',
        ];
        yield 'resample with original width only' => [
            static fn (Convert $c) => $c->resample(200, 200, 72),
            '-density 72x72  -resample "200x200" {in} {out}',
            '-density 72x72 {in} -resample "200x200" {out}',
        ];
        yield 'resample width only' => [
            static fn (Convert $c) => $c->resample(200),
            '-resample "200x0" {in} {out}',
            '{in} -resample "200x0" {out}',
        ];

        // Output options: after the input on both versions
        yield 'density for writing' => [
            static fn (Convert $c) => $c->density(),
            '{in} -density 72x72 {out}',
            '{in} -density 72x72 {out}',
        ];
        yield 'sepia' => [
            static fn (Convert $c) => $c->sepia(),
            '{in} -sepia-tone 80% {out}',
            '{in} -sepia-tone 80% {out}',
        ];
        yield 'raw output option' => [
            static fn (Convert $c) => $c->raw('-strip', false),
            '{in} -strip {out}',
            '{in} -strip {out}',
        ];
        yield 'profile from a file' => [
            static fn (Convert $c) => $c->profile(self::fixture('sRGB_Color_Space_Profile.icm')),
            '{in} -profile {icm} {out}',
            '{in} -profile {icm} {out}',
        ];
        yield 'built-in profile' => [
            static fn (Convert $c) => $c->profile('', 'sRGB.icc'),
            '{in} -profile sRGB.icc {out}',
            '{in} -profile sRGB.icc {out}',
        ];
        yield 'remove profile' => [
            static fn (Convert $c) => $c->removeProfile('iptc'),
            '{in} +profile iptc {out}',
            '{in} +profile iptc {out}',
        ];
        yield 'change profile' => [
            static fn (Convert $c) => $c->changeProfile(
                self::fixture('sRGB_Color_Space_Profile.icm'),
                self::fixture('sRGB_Color_Space_Profile.icm')
            ),
            '{in} -profile {icm}   -profile {icm} {out}',
            '{in} -profile {icm}   -profile {icm} {out}',
        ];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('operations')]
    public function buildsTheOperationForImageMagick6(\Closure $operation, string $im6, string $im7): void
    {
        $this->assertOperation(6, $operation, $im6);
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('operations')]
    public function buildsTheOperationForImageMagick7(\Closure $operation, string $im6, string $im7): void
    {
        $this->assertOperation(7, $operation, $im7);
    }

    /**
     * @return iterable<string, array{\Closure(Convert): Convert}>
     */
    public static function repeatedOperations(): iterable
    {
        yield 'flip' => [static fn (Convert $c) => $c->flip()->flip()];
        yield 'flop' => [static fn (Convert $c) => $c->flop()->flop()];
        yield 'flatten' => [static fn (Convert $c) => $c->flatten()->flatten()];
        yield 'strip' => [static fn (Convert $c) => $c->strip()->strip()];
        yield 'crop' => [static fn (Convert $c) => $c->crop(100, 100)->crop(100, 100)];
        yield 'polaroid' => [static fn (Convert $c) => $c->polaroid()->polaroid()];
        yield 'rotate' => [static fn (Convert $c) => $c->rotate(-45, 'gray')->rotate(-45, 'gray')];
        yield 'background' => [static fn (Convert $c) => $c->background('red')->background('blue')];
        yield 'bordercolor' => [static fn (Convert $c) => $c->bordercolor('red')->bordercolor('red')];
        yield 'quality' => [static fn (Convert $c) => $c->quality(80)->quality(80)];
        yield 'sepia' => [static fn (Convert $c) => $c->sepia()->sepia()];
        yield 'size' => [static fn (Convert $c) => $c->size(200, 200)->size(200, 200)];
        yield 'resize' => [static fn (Convert $c) => $c->resize(200, 200)->resize(200, 200)];
        yield 'resample' => [static fn (Convert $c) => $c->resample(200, 200, 72, 72)->resample(200, 200, 72, 72)];
        yield 'resize after resample' => [static fn (Convert $c) => $c->resample(200, 200, 72, 72)->resize(200, 200)];
        yield 'resample after resize' => [static fn (Convert $c) => $c->resize(200, 200)->resample(200, 200, 72, 72)];
        yield 'density after resample' => [static fn (Convert $c) => $c->resample(200, 200, 72, 72)->density()];
        yield 'resample after density' => [static fn (Convert $c) => $c->density()->resample(200, 200, 72, 72)];
        yield 'change profile' => [static function (Convert $c): Convert {
            $icm = self::fixture('sRGB_Color_Space_Profile.icm');

            return $c->changeProfile($icm, $icm)->changeProfile($icm, $icm);
        }];
    }

    /**
     * @param \Closure(Convert): Convert $operations
     */
    #[Test]
    #[DataProvider('repeatedOperations')]
    public function rejectsConflictingOrRepeatedOperations(\Closure $operations): void
    {
        $this->expectException(\BadMethodCallException::class);

        $operations(self::karlaFor(7)->convert()->input(self::fixture('demo.jpg')));
    }

    /**
     * Operations whose flag is part of another operation's flag, which must not count as already set.
     *
     * @return iterable<string, array{\Closure(Convert): Convert}>
     */
    public static function operationsWithOverlappingNames(): iterable
    {
        yield 'size after resize' => [static fn (Convert $c) => $c->resize(100, 100)->size(10, 10)];
        yield 'resize after size' => [static fn (Convert $c) => $c->size(10, 10)->resize(100, 100)];
    }

    /**
     * @param \Closure(Convert): Convert $operations
     */
    #[Test]
    #[DataProvider('operationsWithOverlappingNames')]
    public function allowsOperationsWhoseNamesOverlap(\Closure $operations): void
    {
        $convert = $operations(self::karlaFor(7)->convert()->input(self::fixture('demo.jpg')));

        self::assertCount(2, $convert->getQuery()->getInputOptions());
    }

    /**
     * @return iterable<string, array{\Closure(Convert): Convert, class-string<\Throwable>}>
     */
    public static function invalidArguments(): iterable
    {
        $missingIcm = static fn () => self::fixture('demo.jpg') . '.icm';

        yield 'unknown colour' => [
            static fn (Convert $c) => $c->background('christmas'),
            \InvalidArgumentException::class,
        ];
        yield 'unknown border colour' => [
            static fn (Convert $c) => $c->bordercolor('grenish'),
            \InvalidArgumentException::class,
        ];
        yield 'polaroid angle above 360' => [
            static fn (Convert $c) => $c->polaroid(400),
            \InvalidArgumentException::class,
        ];
        yield 'negative polaroid angle' => [
            static fn (Convert $c) => $c->polaroid(-10),
            \InvalidArgumentException::class,
        ];
        yield 'quality for a format without quality' => [
            static fn (Convert $c) => $c->quality(80, 'pdf'),
            \InvalidArgumentException::class,
        ];
        yield 'quality above 100' => [static fn (Convert $c) => $c->quality(102), \RangeException::class];
        yield 'sepia above 99' => [static fn (Convert $c) => $c->sepia(120), \InvalidArgumentException::class];
        yield 'resize without size' => [
            static fn (Convert $c) => $c->resize(null, null),
            \InvalidArgumentException::class,
        ];
        yield 'resize with unknown aspect' => [
            static fn (Convert $c) => $c->resize(100, 100, true, true, 'stretch'),
            \InvalidArgumentException::class,
        ];
        yield 'profile path and name' => [
            static fn (Convert $c) => $c->profile(self::fixture('sRGB_Color_Space_Profile.icm'), 'sRGB.icc'),
            \LogicException::class,
        ];
        yield 'profile without path or name' => [static fn (Convert $c) => $c->profile(), \LogicException::class];
        yield 'missing profile' => [
            static fn (Convert $c) => $c->profile($missingIcm()),
            \InvalidArgumentException::class,
        ];
        yield 'profile path with null byte' => [
            static fn (Convert $c) => $c->profile(self::fixture('sRGB_Color_Space_Profile.icm') . "\0"),
            \InvalidArgumentException::class,
        ];
        yield 'change to a missing profile' => [
            static fn (Convert $c) => $c->changeProfile(self::fixture('sRGB_Color_Space_Profile.icm'), $missingIcm()),
            \InvalidArgumentException::class,
        ];
        yield 'change from a missing profile' => [
            static fn (Convert $c) => $c->changeProfile($missingIcm(), self::fixture('sRGB_Color_Space_Profile.icm')),
            \InvalidArgumentException::class,
        ];
    }

    /**
     * @param \Closure(Convert): Convert $operation
     * @param class-string<\Throwable> $exception
     */
    #[Test]
    #[DataProvider('invalidArguments')]
    public function rejectsInvalidArguments(\Closure $operation, string $exception): void
    {
        $this->expectException($exception);

        $operation(self::karlaFor(7)->convert()->input(self::fixture('demo.jpg')));
    }

    #[Test]
    public function escapesFileNamesWithSpaces(): void
    {
        $input = $this->tempDir() . '/demo image.jpg';
        copy(self::fixture('demo.jpg'), $input);
        $output = $this->tempDir() . '/output image.png';

        $command = self::karlaFor(6)->convert()->input($input)->output($output)->getCommand();

        // Karla resolves the input path (on Windows that also turns / into \)
        $resolved = (string) realpath($input);
        self::assertCommand(6, 'convert', escapeshellarg($resolved) . ' ' . escapeshellarg($output), $command);
    }

    #[Test]
    public function acceptsAReadOnlyInputFile(): void
    {
        $input = $this->tempDir() . '/read-only.jpg';
        copy(self::fixture('demo.jpg'), $input);
        chmod($input, 0444);
        $output = $this->tempDir() . '/out.png';

        $command = self::karlaFor(7)->convert()->input($input)->output($output)->getCommand();

        $resolved = (string) realpath($input);
        self::assertCommand(7, 'convert', escapeshellarg($resolved) . ' ' . escapeshellarg($output), $command);
    }

    #[Test]
    #[IgnoreDeprecations]
    public function deprecatedInAndOutBuildTheSameCommand(): void
    {
        $output = $this->tempDir() . '/out.png';
        // PHP 8.4 reports calls to methods marked #[\Deprecated]; earlier versions ignore the attribute
        if (PHP_VERSION_ID >= 80400) {
            $this->expectUserDeprecationMessage(
                'Method Karla\\Program\\Convert::in() is deprecated since 1.2.0, use input() instead'
            );
            $this->expectUserDeprecationMessage(
                'Method Karla\\Program\\Convert::out() is deprecated since 1.2.0, use output() instead'
            );
        }

        self::assertSame(
            self::karlaFor(7)->convert()->input(self::fixture('demo.jpg'))->output($output)->getCommand(),
            self::karlaFor(7)->convert()->in(self::fixture('demo.jpg'))->out($output)->getCommand()
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'missing file' => ['/no/such/demo.jpg'];
        yield 'null byte' => ["/tmp/demo.jpg\0.png"];
    }

    #[Test]
    #[DataProvider('invalidInputs')]
    public function rejectsAnInvalidInputFile(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::karlaFor(7)->convert()->input($input);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function outputPathsWithNullBytes(): iterable
    {
        yield 'in the folder' => ["/out\0dir/out.png"];
        yield 'in the file name' => ["/out.png\0.sh"];
    }

    #[Test]
    #[DataProvider('outputPathsWithNullBytes')]
    public function rejectsAnOutputPathWithANullByte(string $path): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Path contains null bytes');

        self::karlaFor(7)->convert()->output($this->tempDir() . $path);
    }

    #[Test]
    public function rejectsAMissingOutputFolder(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('could not be located');

        self::karlaFor(7)->convert()->output($this->tempDir() . '/missing/out.png');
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

        self::karlaFor(7)->convert()->output($folder . '/out.png');
    }

    #[Test]
    public function needsAnOutputFile(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('without an output file');

        self::karlaFor(7)->convert()->input(self::fixture('demo.jpg'))->getCommand();
    }

    #[Test]
    public function needsAnInputFile(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('without an input file');

        self::karlaFor(7)->convert()->output($this->tempDir() . '/out.png')->getCommand();
    }

    #[Test]
    public function cannotBeCloned(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $convert = self::karlaFor(7)->convert();
        $copy = clone $convert;
    }

    #[Test]
    public function needsABinPathAndBinary(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Convert('', 'convert');
    }

    #[Test]
    public function needsABinary(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Convert('/usr/bin/', '');
    }

    #[Test]
    public function knowsTheImageMagickPrograms(): void
    {
        self::assertTrue(Convert::validProgram('convert'));
        self::assertTrue(Convert::validProgram('identify'));
        self::assertFalse(Convert::validProgram('git'));
    }

    /**
     * @param \Closure(Convert): Convert $operation
     */
    private function assertOperation(int $version, \Closure $operation, string $arguments): void
    {
        $output = $this->tempDir() . '/out.png';
        $convert = self::karlaFor($version)->convert()->input(self::fixture('demo.jpg'));

        $command = $operation($convert)->output($output)->getCommand();

        $arguments = strtr($arguments, [
            '{in}' => self::demoImage(),
            '{out}' => escapeshellarg($output),
            '{icm}' => escapeshellarg(self::fixture('sRGB_Color_Space_Profile.icm')),
        ]);
        self::assertCommand($version, 'convert', $arguments, $command);
    }
}
