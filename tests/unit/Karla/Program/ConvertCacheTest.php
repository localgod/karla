<?php
use Karla\Cache\File;
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;

/**
 * Convert cache Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-12-18
 */
/**
 * Tests Convert::execute() with a cache, against the installed ImageMagick.
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class ConvertCacheTest extends PHPUnit\Framework\TestCase
{
    private string $testDataPath;

    private string $cachePath;

    private string $outputPath;

    protected function setUp(): void
    {
        if (! TestHelper::isImageMagickAvailable(PATH_TO_IMAGEMAGICK)) {
            $this->markTestSkipped('The imagemagick executables are not available.');
        }
        $this->testDataPath = realpath(__DIR__ . '/../../_data/');
        $this->cachePath = sys_get_temp_dir() . '/karla_cache_' . uniqid();
        $this->outputPath = sys_get_temp_dir() . '/karla_cache_output_' . uniqid();
        mkdir($this->cachePath);
        mkdir($this->outputPath);
    }

    protected function tearDown(): void
    {
        foreach ([$this->cachePath ?? null, $this->outputPath ?? null] as $dir) {
            if ($dir !== null && is_dir($dir)) {
                array_map('unlink', glob($dir . '/*') ?: []);
                rmdir($dir);
            }
        }
    }

    private function karla(): Karla
    {
        return new Karla(PATH_TO_IMAGEMAGICK, new File($this->cachePath));
    }

    /**
     * Test that the first run stores the image in the cache and returns the cached file.
     *
     */
    #[Test]
    public function firstRunStoresImageInCache(): void
    {
        $output = $this->outputPath . '/flip.png';

        $cached = $this->karla()->convert()
            ->input($this->testDataPath . '/demo.jpg')
            ->flip()
            ->output($output)
            ->execute();

        $this->assertStringStartsWith($this->cachePath, $cached);
        $this->assertNotFalse(getimagesize($cached), 'The cached file is not a readable image');
        $this->assertFileDoesNotExist($output, 'The output file should be removed once it is cached');
    }

    /**
     * Test that a second identical run returns the cached file without running ImageMagick again.
     *
     */
    #[Test]
    public function secondRunReturnsCachedImage(): void
    {
        $run = fn () => $this->karla()->convert()
            ->input($this->testDataPath . '/demo.jpg')
            ->flip()
            ->output($this->outputPath . '/flip.png')
            ->execute();

        $cached = $run();
        file_put_contents($cached, 'marker');

        $this->assertSame($cached, $run());
        $this->assertStringEqualsFile($cached, 'marker', 'ImageMagick ran again instead of using the cache');
    }

    /**
     * Test that different operations are cached separately.
     *
     */
    #[Test]
    public function differentOperationsAreCachedSeparately(): void
    {
        $flipped = $this->karla()->convert()
            ->input($this->testDataPath . '/demo.jpg')
            ->flip()
            ->output($this->outputPath . '/out.png')
            ->execute();
        $flopped = $this->karla()->convert()
            ->input($this->testDataPath . '/demo.jpg')
            ->flop()
            ->output($this->outputPath . '/out.png')
            ->execute();

        $this->assertNotSame($flipped, $flopped);
        $this->assertFileExists($flipped);
        $this->assertFileExists($flopped);
    }

    /**
     * Test that a run served from the cache resets the query, like any other run.
     *
     */
    #[Test]
    public function cachedRunResetsQuery(): void
    {
        $convert = $this->karla()->convert()->input($this->testDataPath . '/demo.jpg')->flip()->output($this->outputPath . '/flip.png');
        $convert->execute();

        $convert = $this->karla()->convert()->input($this->testDataPath . '/demo.jpg')->flip()->output($this->outputPath . '/flip.png');
        $convert->execute();

        $this->assertSame([], $convert->getQuery()->getInputOptions());
    }
}
