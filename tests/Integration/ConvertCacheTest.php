<?php

declare(strict_types=1);

namespace Karla\Tests\Integration;

use Karla\Cache\File;
use Karla\Program\Convert;
use Karla\Program\ImageMagick;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Convert::execute() with a cache, on the installed ImageMagick.
 */
#[CoversClass(Convert::class)]
#[CoversClass(ImageMagick::class)]
#[CoversClass(File::class)]
final class ConvertCacheTest extends IntegrationTestCase
{
    private string $cacheDir;

    private string $outputDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDir = $this->tempDir() . '/cache';
        $this->outputDir = $this->tempDir() . '/output';
        mkdir($this->cacheDir);
        mkdir($this->outputDir);
    }

    #[Test]
    public function storesTheImageInTheCacheAndRemovesTheOutputFile(): void
    {
        $output = $this->outputDir . '/flip.png';

        $cached = $this->flip($output)->execute();

        self::assertStringStartsWith($this->cacheDir . '/', $cached);
        self::assertNotFalse(getimagesize($cached), 'The cached file is not a readable image');
        self::assertFileDoesNotExist($output);
    }

    #[Test]
    public function servesARepeatedOperationFromTheCacheWithoutRunningImageMagick(): void
    {
        $cached = $this->flip($this->outputDir . '/flip.png')->execute();
        file_put_contents($cached, 'marker');

        self::assertSame($cached, $this->flip($this->outputDir . '/flip.png')->execute());
        self::assertStringEqualsFile($cached, 'marker', 'ImageMagick ran again instead of using the cache');
    }

    #[Test]
    public function cachesDifferentOperationsSeparately(): void
    {
        $convert = fn () => self::karla(new File($this->cacheDir))->convert()->input(self::fixture('demo.jpg'));

        $flipped = $convert()->flip()->output($this->outputDir . '/out.png')->execute();
        $flopped = $convert()->flop()->output($this->outputDir . '/out.png')->execute();

        self::assertNotSame($flipped, $flopped);
        self::assertFileExists($flipped);
        self::assertFileExists($flopped);
    }

    #[Test]
    public function resetsTheQueryWhenServedFromTheCache(): void
    {
        $this->flip($this->outputDir . '/flip.png')->execute();
        $convert = $this->flip($this->outputDir . '/flip.png');

        $convert->execute();

        self::assertSame([], $convert->getQuery()->getInputOptions());
    }

    private function flip(string $output): Convert
    {
        return self::karla(new File($this->cacheDir))->convert()
            ->input(self::fixture('demo.jpg'))
            ->flip()
            ->output($output);
    }
}
