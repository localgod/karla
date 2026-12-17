<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * Layers Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2012-04-05
 */
/**
 * Layers Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class LayersTest extends PHPUnit\Framework\TestCase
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
    public function layers()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->layers('flatten')
            ->out('test-200x200.png')
            ->getCommand();
        $input = TestHelper::escapePath($this->testDataPath.'/demo.jpg');
        $output = escapeshellarg('./test-200x200.png');
        // ImageMagick 7 only applies operators to images already read, so they follow the input file
        $arguments = TestHelper::getImageMagickVersion(PATH_TO_IMAGEMAGICK) >= 7
            ? $input.' -layers flatten '.$output
            : '-layers flatten '.$input.' '.$output;
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', $arguments);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function layersWithIvalidMethod()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->layers('christmas')
            ->out('test-200x200.png')
            ->getCommand();
    }
}
