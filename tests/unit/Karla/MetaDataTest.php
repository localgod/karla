<?php
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;


/**
 * MetaData Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2013-05-11
 */
/**
 * MetaData Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class MetaDataTest extends PHPUnit\Framework\TestCase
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
		$this->testDataPath = realpath(__DIR__.'/../_data/');
	}
    /**
     * Meta data obejct
     *
     * @var MetaData
     */
    protected $object;

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
        $this->object = null;
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getResolutionHeight()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(null, $this->object->getResolutionHeight());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getResolutionHeightVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(null, $this->object->getResolutionHeight());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getResolutionWidthVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(null, $this->object->getResolutionWidth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getResolutionWidth()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(null, $this->object->getResolutionWidth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function parseMethods()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(null, $this->object->getResolutionWidth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function parseMethodsVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->verbose()
            ->execute(true, false);
        $this->assertEquals(null, $this->object->getResolutionWidth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getFormatVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('jpeg', $this->object->getFormat());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getFormat()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('jpeg', $this->object->getFormat());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getDepthVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(8, $this->object->getDepth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getDepth()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(8, $this->object->getDepth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getColorspaceVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('srgb', $this->object->getColorspace());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getColorspace()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('srgb', $this->object->getColorspace());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getGeometryVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertArrayHasKey(0, $this->object->getGeometry());
        $this->assertArrayHasKey(1, $this->object->getGeometry());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getGeometry()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertArrayHasKey(0, $this->object->getGeometry());
        $this->assertArrayHasKey(1, $this->object->getGeometry());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getHeightVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(100, $this->object->getHeight());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getHeight()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(100, $this->object->getHeight());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getWidthVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(100, $this->object->getWidth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getWidth()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals(100, $this->object->getWidth());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function listRawVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertStringStartsWith('<ul>', $this->object->listRaw());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function listRaw()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertStringStartsWith('<ul>', $this->object->listRaw());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getUnitVerbose()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->verbose()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('Pixels Per Inch', $this->object->getUnit());
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getUnit()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('Pixels Per Inch', $this->object->getUnit());
    }

     /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function getHash()
    {
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->assertEquals('39243b5cd4e795d41ee6aa79e6762939', $this->object->getHash());
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function getHashWithInvalidAlgorithm()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->object = Karla::perform(PATH_TO_IMAGEMAGICK)->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false);
        $this->object->getHash('sha');
    }

    /**
     * Test that unsupported hash algorithms are rejected.
     *
     */
    #[Test]
    public function getHashWithUnsupportedAlgorithm(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK))->identify()
            ->in($this->testDataPath.'/demo.jpg')
            ->execute(true, false)
            ->getHash('sha1');
    }
}
