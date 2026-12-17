<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * Crop Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2012-04-05
 */
/**
 * Crop Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class CropTest extends PHPUnit\Framework\TestCase
{
    /**
     * Path to test files
     *
     * @var string
     */
    private $testDataPath;
    
	/**
	 * Sets up the fixture, for example, opens a network connection.
	 * This method is called before a test is executed.
	 *
	 * 
	 */
	protected function setUp(): void
	{
		if (! TestHelper::isImageMagickAvailable(PATH_TO_IMAGEMAGICK)) {
			$this->markTestSkipped('The imagemagick executables are not available.');
		}
		$this->testDataPath = realpath(__DIR__.'/../../_data/');
	}
    /**
     * Test
     *
     *
     * @return crop
     */
    #[Test]
    public function crop()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->crop(100, 100)
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-crop 100x100+0+0 +repage '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     *
     * @return crop
     */
    #[Test]
    public function cropWidthOffset()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->crop(100, 100, 10, 10)
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-crop 100x100+10+10 +repage '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     *
     * @return crop
     */
    #[Test]
    public function cropWidthNegativeOffset()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->crop(100, 100, - 10, - 10)
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-crop 100x100-10-10 +repage '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * @return crop
     */
    #[Test]
    public function cropTwice()
    {
        $this->expectException(BadMethodCallException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->crop(100, 100)
            ->crop(100, 100)
            ->out('test-200x200.png')
            ->getCommand();
    }
}