<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * Density Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2014-07-15
 */
/**
 * Density Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class DensityTest extends PHPUnit\Framework\TestCase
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
    public function density()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->density()
            ->out('test-1920x1200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -density 72x72 '.escapeshellarg('./test-1920x1200.png'), 6);
        $this->assertEquals($expected, $actual);
    }
    
    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function densityAsAnInputputArgument()
    {
    	$actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
    	->in($this->testDataPath.'/demo.jpg')
    	->density(72, 72, false)
    	->out('test-1920x1200.png')
    	->getCommand();
    	$expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-density 72x72 '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-1920x1200.png'), 6);
    	$this->assertEquals($expected, $actual);
    }
    
    /**
     * Test
     *
     * @return crop
     */
    #[Test]
    public function callDensityWithInvalidOutputSelection()
    {
        //$this->expectException(InvalidArgumentException::class);
    	$actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
    	->in($this->testDataPath.'/demo.jpg')
    	->density(72, 72, 3)
    	->out('test-200x200.png')
    	->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -density 72x72 '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }
}
