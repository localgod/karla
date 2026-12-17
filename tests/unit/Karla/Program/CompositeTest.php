<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2013-05-14
 */
/**
 * Composite Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class CompositeTest extends PHPUnit\Framework\TestCase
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
    public function basefile()
    {
        $this->assertInstanceOf('Karla\Program\Composite', Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->basefile());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function changefile()
    {
        $this->assertInstanceOf('Karla\Program\Composite', Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->changefile());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function outputfile()
    {
        $this->assertInstanceOf('Karla\Program\Composite', Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->outputfile());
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
        $this->assertInstanceOf('Karla\Program\Composite', Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->raw(''));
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
        $object = clone Karla::perform(PATH_TO_IMAGEMAGICK)->composite();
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
        $this->assertNotNull(Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->getCommand());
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
        $this->markTestIncomplete('This test has not been implemented yet.');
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
    public function validProgram()
    {
        $this->assertTrue(Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->validProgram('composite'));
        $this->assertFalse(Karla::perform(PATH_TO_IMAGEMAGICK)->composite()
            ->validProgram('git'));
    }
}
