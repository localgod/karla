<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * Profile Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2014-07-15
 */
/**
 * Profile Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class ProfileTest extends PHPUnit\Framework\TestCase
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
    public function profile()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->profile($this->testDataPath.'/sRGB_Color_Space_Profile.icm')
            ->out('test-1920x1200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -profile '.TestHelper::escapePath($this->testDataPath.'/sRGB_Color_Space_Profile.icm').' '.escapeshellarg('./test-1920x1200.png'), 6);
        $this->assertEquals($expected, $actual);
    }
    
    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function profileWithBuildinProfile()
    {
    	$actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
    	->in($this->testDataPath.'/demo.jpg')
    	->profile('','sRGB.icc')
    	->out('test-1920x1200.png')
    	->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -profile sRGB.icc '.escapeshellarg('./test-1920x1200.png'), 6);
    	$this->assertEquals($expected, $actual);
    }
    
    /**
     * Test
     *
     * @return crop
     */
    #[Test]
    public function profileWithBothPathAndProfilenameAsArgument()
    {
        $this->expectException(LogicException::class);
    	(new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
    	->in($this->testDataPath.'/demo.jpg')
    	->profile('tests/_data/sRGB_Color_Space_Profile.icm','sRGB.icc')
    	->out('test-200x200.png')
    	->getCommand();
    }

    /**
     * Test that the profile path is rejected when it contains a null byte.
     *
     */
    #[Test]
    public function profileWithNullByte(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->profile($this->testDataPath."/sRGB_Color_Space_Profile.icm\0");
    }
}
