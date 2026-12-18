<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Karla;
use Karla\Program\Composite;
use Karla\Program\Convert;
use Karla\Program\Identify;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Karla::class)]
final class KarlaTest extends TestCase
{
    #[Test]
    public function createsEachProgram(): void
    {
        $karla = self::karlaFor(7);

        self::assertInstanceOf(Convert::class, $karla->convert());
        self::assertInstanceOf(Identify::class, $karla->identify());
        self::assertInstanceOf(Composite::class, $karla->composite());
    }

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
    public function usesTheGivenVersionWithoutDetectingIt(int $version): void
    {
        // The bin path has no ImageMagick, so the commands show the version wasn't detected
        $command = self::karlaFor($version)->identify()->in(self::fixture('demo.jpg'))->getCommand();

        self::assertCommand($version, 'identify', self::demoImage(), $command);
    }

    #[Test]
    public function rejectsAMissingBinPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Bin path not found');

        new Karla($this->tempDir() . '/missing/');
    }

    #[Test]
    public function rejectsABinPathWithoutImageMagick(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ImageMagick could not be located');

        new Karla($this->tempDir());
    }

    #[Test]
    public function rawOnlyRunsImageMagickPrograms(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("'notaprogram' is not an ImageMagick program");

        self::karlaFor(7)->raw('notaprogram');
    }

    #[Test]
    #[DataProvider('versions')]
    #[IgnoreDeprecations]
    public function deprecatedPerformReturnsANewInstanceEachTime(int $version): void
    {
        $binPath = dirname(self::fixture('demo.jpg'));
        self::expectPerformDeprecation($this);

        self::assertNotSame(Karla::perform($binPath, null, $version), Karla::perform($binPath, null, $version));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function deprecatedPerformNamesTheMissingBinPath(): void
    {
        $binPath = $this->tempDir() . '/missing/';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($binPath);
        self::expectPerformDeprecation($this);

        Karla::perform($binPath);
    }

    /**
     * PHP 8.4 reports calls to methods marked #[\Deprecated]; earlier versions ignore the attribute.
     */
    private static function expectPerformDeprecation(self $test): void
    {
        if (PHP_VERSION_ID >= 80400) {
            $test->expectUserDeprecationMessage('Method Karla\\Karla::perform() is deprecated since 1.2.0, '
                . 'use new Karla($binPath, $cache, $version) instead');
        }
    }

    #[Test]
    #[RequiresOperatingSystem('Linux|Darwin')]
    public function putsTheBinPathFirstOnPathAndQuotesIt(): void
    {
        $binPath = $this->tempDir() . '/image magick/';
        mkdir($binPath);

        $command = (new Karla($binPath, null, 7))->identify()->in(self::fixture('demo.jpg'))->getCommand();

        self::assertStringStartsWith('export PATH=' . escapeshellarg($binPath) . ':"$PATH";magick identify ', $command);
    }
}
