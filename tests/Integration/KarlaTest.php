<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\CommandBuilder;
use Karla\Karla;
use Karla\Platform;
use Karla\Program\Identify;
use Karla\Program\ImageMagick;
use Karla\Tests\Support\ImageMagick as InstalledImageMagick;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Karla::class)]
#[CoversClass(Platform::class)]
#[CoversClass(Identify::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(CommandBuilder::class)]
final class KarlaTest extends IntegrationTestCase
{
    #[Test]
    public function detectsTheInstalledVersion(): void
    {
        // Karla caches the detected version per bin path; "./" gives a path it hasn't seen, so detection really runs
        $karla = new Karla(InstalledImageMagick::binPath() . './');

        $command = $karla->identify()->in(self::fixture('demo.jpg'))->getCommand();

        self::assertCommand(self::imageMagickVersion(), 'identify', self::demoImage(), $command);
    }

    #[Test]
    public function runsAProgramWithRawArguments(): void
    {
        $output = self::karla()->raw('identify', '-version');

        self::assertStringContainsString('Version: ImageMagick ' . InstalledImageMagick::version() . '.', $output);
    }

    /**
     * The configured folder must win over other ImageMagick binaries on PATH. On Windows Karla calls binaries by their
     * full path, so this only concerns the PATH prefix used on Unix.
     */
    #[Test]
    #[RequiresOperatingSystem('Linux|Darwin')]
    public function prefersTheConfiguredFolderOverOtherImageMagickOnPath(): void
    {
        $fake = $this->tempDir() . '/fake bin';
        mkdir($fake);
        foreach (['convert', 'magick'] as $name) {
            file_put_contents($fake . '/' . $name, "#!/bin/sh\necho 'not ImageMagick' >&2\nexit 1\n");
            chmod($fake . '/' . $name, 0755);
        }
        $path = (string) getenv('PATH');
        putenv('PATH=' . $fake . PATH_SEPARATOR . $path);

        try {
            $result = self::karla()->convert()
                ->input(self::fixture('demo.jpg'))
                ->output($this->tempDir() . '/out.png')
                ->executeWithResult();
        } finally {
            putenv('PATH=' . $path);
        }

        self::assertSame('', $result->error);
        self::assertTrue($result->isSuccess());
    }
}
