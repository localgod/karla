<?php
use Karla\Karla;
use Karla\Program\Convert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Convert execution Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-12-17
 */
/**
 * Runs convert operations against the installed ImageMagick, so a command the installed version
 * rejects fails the build (the other tests only compare command strings).
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class ConvertExecutionTest extends PHPUnit\Framework\TestCase
{
    private string $testDataPath;

    private string $outputPath;

    protected function setUp(): void
    {
        if (! TestHelper::isImageMagickAvailable(PATH_TO_IMAGEMAGICK)) {
            $this->markTestSkipped('The imagemagick executables are not available.');
        }
        $this->testDataPath = realpath(__DIR__ . '/../../_data/');
        $this->outputPath = sys_get_temp_dir() . '/karla_execution_' . uniqid();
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
     * @return array<string, array{string, Closure(Convert): Convert}>
     */
    public static function operations(): array
    {
        return [
            'format' => ['png', fn (Convert $c) => $c],
            'resize' => ['jpg', fn (Convert $c) => $c->resize(100, 100)],
            'quality' => ['jpg', fn (Convert $c) => $c->quality(10)],
            'crop' => ['jpg', fn (Convert $c) => $c->crop(100, 100, 50, 50)],
            'flip' => ['jpg', fn (Convert $c) => $c->flip()],
            'flop' => ['jpg', fn (Convert $c) => $c->flop()],
            'type' => ['jpg', fn (Convert $c) => $c->type('Grayscale')],
            'sepia' => ['jpg', fn (Convert $c) => $c->sepia(80)],
            'polaroid' => ['png', fn (Convert $c) => $c->polaroid(10)->bordercolor('#ffffff')->background('#000000')],
            'rotate' => ['png', fn (Convert $c) => $c->rotate(45, 'gray')],
            'colorspace' => ['jpg', fn (Convert $c) => $c->colorspace('Gray')],
            'strip' => ['jpg', fn (Convert $c) => $c->strip()],
            'flatten' => ['png', fn (Convert $c) => $c->flatten()],
            'layers' => ['png', fn (Convert $c) => $c->layers('merge')],
            'gravity' => ['jpg', fn (Convert $c) => $c->gravity('center')->crop(50, 50)],
            'density' => ['jpg', fn (Convert $c) => $c->density(150, 150, false)],
            'resample' => ['jpg', fn (Convert $c) => $c->resample(36, 36)],
            'size' => ['jpg', fn (Convert $c) => $c->size(100, 100)],
            'raw' => ['png', fn (Convert $c) => $c->raw('-vignette 5x65000 -gaussian-blur 20')],
        ];
    }

    /**
     * Test that the operation runs and writes a readable image.
     *
     * @param Closure(Convert): Convert $operation
     */
    #[Test]
    #[DataProvider('operations')]
    public function operationWritesImage(string $extension, Closure $operation): void
    {
        $output = $this->outputPath . '/out.' . $extension;
        $convert = (new Karla(PATH_TO_IMAGEMAGICK))->convert()->input($this->testDataPath . '/demo.jpg');

        $operation($convert)->output($output)->execute();

        $this->assertFileExists($output, 'ImageMagick did not write an image');
        $this->assertNotFalse(getimagesize($output), 'ImageMagick wrote an unreadable image');
    }

    /**
     * Test that settings apply to operators given before them, as with ImageMagick 6.
     *
     */
    #[Test]
    public function rotateFillsCornersWithBackground(): void
    {
        // ImageMagick's txt: format lists each pixel, e.g. "0,0: (255,0,0)  #FF0000  red"
        $output = $this->outputPath . '/rotate.txt';

        (new Karla(PATH_TO_IMAGEMAGICK))->convert()
            ->input($this->testDataPath . '/demo.jpg')
            ->rotate(45, '#ff0000')
            ->output($output)
            ->execute();

        $pixels = file($output, FILE_IGNORE_NEW_LINES) ?: [];
        $this->assertMatchesRegularExpression('/^0,0: .* #FF0000/i', $pixels[1] ?? '');
    }
}
