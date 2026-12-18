<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * Resize Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2012-04-05
 */
/**
 * Resize Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class ResizeTest extends PHPUnit\Framework\TestCase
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
     * 
     */
    #[Test]
    public function resize()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->resize(100, 100)
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-resize "100x100>" '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function resizeWithResample()
    {
        $this->expectException(BadMethodCallException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->resample(200, 200, 72, 72)
            ->resize(200, 200)
            ->out('test-200x200.png')
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function resizeTwice()
    {
        $this->expectException(BadMethodCallException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->resize(200, 200)
            ->resize(200, 200)
            ->out('test-200x200.png')
            ->getCommand();
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function resizeWithoutMaintainingAspectRatio()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->resize(200, 200, false)
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-resize "200x200>!" '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test that resize needs a width or a height.
     *
     */
    #[Test]
    public function resizeWithoutWidthOrHeight(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->resize(null, null);
    }

    /**
     * Test that only the fit and fill aspects are accepted.
     *
     */
    #[Test]
    public function resizeWithInvalidAspect(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->resize(100, 100, true, true, 'stretch');
    }

    /**
     * Test that the fill aspect adds ^ to the geometry.
     *
     */
    #[Test]
    public function resizeToFill(): void
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->resize(100, 100, true, true, \Karla\Action\Resize::ASPECT_FILL)
            ->output('test-100x100.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-resize "100x100^>" '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-100x100.png'), 6);
        $this->assertEquals($expected, $actual);
    }
}
