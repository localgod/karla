<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;

/**
 * MetaData resolution Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-12-18
 */
/**
 * Tests resolution and unit parsing on images written with a known resolution by the installed ImageMagick.
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class MetaDataResolutionTest extends PHPUnit\Framework\TestCase
{
    private string $testDataPath;

    private string $outputPath;

    protected function setUp(): void
    {
        if (! TestHelper::isImageMagickAvailable(PATH_TO_IMAGEMAGICK)) {
            $this->markTestSkipped('The imagemagick executables are not available.');
        }
        $this->testDataPath = realpath(__DIR__ . '/../_data/');
        $this->outputPath = sys_get_temp_dir() . '/karla_resolution_' . uniqid();
        mkdir($this->outputPath);
    }

    protected function tearDown(): void
    {
        if (isset($this->outputPath) && is_dir($this->outputPath)) {
            array_map('unlink', glob($this->outputPath . '/*') ?: []);
            rmdir($this->outputPath);
        }
    }

    /**
     * Write a copy of the test image with the given resolution and units, and return its verbose metadata.
     */
    private function metaData(string $units, int $density): \Karla\MetaData
    {
        $karla = new Karla(PATH_TO_IMAGEMAGICK);
        $file = $this->outputPath . '/' . $units . '.jpg';
        $karla->convert()
            ->input($this->testDataPath . '/demo.jpg')
            ->raw('-units ' . $units . ' -density ' . $density)
            ->output($file)
            ->execute();

        return $karla->identify()->in($file)->verbose()->execute(true, false);
    }

    /**
     * Test that a resolution in pixels per inch is read as is.
     *
     */
    #[Test]
    public function pixelsPerInch(): void
    {
        $metaData = $this->metaData('PixelsPerInch', 300);

        $this->assertSame(300, $metaData->getResolutionWidth());
        $this->assertSame(300, $metaData->getResolutionHeight());
        $this->assertSame('Pixels Per Inch', $metaData->getUnit());
    }

    /**
     * Test that a resolution in pixels per centimetre is converted to pixels per inch.
     *
     */
    #[Test]
    public function pixelsPerCentimeterIsConvertedToPixelsPerInch(): void
    {
        // 118 pixels per centimetre is 299.72 pixels per inch
        $metaData = $this->metaData('PixelsPerCentimeter', 118);

        $this->assertSame(300, $metaData->getResolutionWidth());
        $this->assertSame(300, $metaData->getResolutionHeight());
        $this->assertSame('Pixels Per Inch', $metaData->getUnit());
    }
}
