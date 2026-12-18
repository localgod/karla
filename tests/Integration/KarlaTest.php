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
}
