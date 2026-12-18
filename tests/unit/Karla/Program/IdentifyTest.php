<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * Identify Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2012-04-05
 */
/**
 * Identify Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class IdentifyTest extends PHPUnit\Framework\TestCase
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
    public function in()
    {
        $command = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->getCommand();
        $this->assertEquals(TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'identify', TestHelper::escapePath($this->testDataPath.'/demo.jpg')), $command);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function invalidInputfile()
    {
        $this->expectException(InvalidArgumentException::class);
        $command = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo2.jpg')
            ->getCommand();
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function execute()
    {
        $result = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute();
        $this->assertTrue(preg_match('/demo\.jpg\sJPEG\s100x100\s100x100\+0\+0\s8-bit\ssRGB.*/', $result) == 1);
    }

    /**
     * Test
     * 
     *
     * 
     */
    #[Test]
    public function executeNoRaw()
    {
        $result = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertInstanceOf('Karla\Metadata', $result);
    }

    /**
     * Test
     * 
     *
     * 
     */
    #[Test]
    public function executeNoRawVerbose()
    {
        $result = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertInstanceOf('Karla\Metadata', $result);
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function executeNoReset()
    {
        $result = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(false);
        $this->assertTrue(preg_match('/demo\.jpg\sJPEG\s100x100\s100x100\+0\+0\s8-bit\ssRGB.*/', $result) == 1);
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function executeNoResetNoRaw()
    {
        $result = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(false, false);
        $this->assertInstanceOf('Karla\Metadata', $result);
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function verbose()
    {
        $command = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->verbose()
            ->getCommand();
        $this->assertEquals(TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'identify', '-verbose '.TestHelper::escapePath($this->testDataPath.'/demo.jpg')), $command);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function verboseTwice()
    {
        $this->expectException(BadMethodCallException::class);
        $command = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->verbose()
            ->verbose()
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function __clone()
    {
        $this->expectException(BadMethodCallException::class);
        $object = clone Karla::perform(PATH_TO_IMAGEMAGICK)->identify();
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getCommand()
    {
        $this->assertNotNull(Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->getCommand());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function reset()
    {
        $this->markTestIncomplete('This test has not been implemented yet.');
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function raw()
    {
        $this->assertInstanceOf('Karla\Program\Identify', Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->raw(''));
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function validProgram()
    {
        $this->assertTrue(Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->validProgram('identify'));
        $this->assertFalse(Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->validProgram('git'));
    }

    /**
     * Test that the input path is rejected when it contains a null byte.
     *
     */
    #[Test]
    public function inWithNullByte(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK))->identify()->in($this->testDataPath."/demo.jpg\0.png");
    }
}
