<?php
/**
 * Convert Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2012-04-05
 */
use Karla\Karla;
use PHPUnit\Framework\Attributes\Test;

/**
 * Convert Test class
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class ConvertTest extends PHPUnit\Framework\TestCase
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
     */
    #[Test]
    public function invalidInputfile()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo2.jpg')
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function inputfileWithoutOutputfile()
    {
        $this->expectException(RuntimeException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function outputfileWithoutInputfile()
    {
        $this->expectException(RuntimeException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->out('test-1920x1200.png')
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function invalidOutputfile()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->out('/nowhere/test-1920x1200.png')
            ->getCommand();
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function inputfileAndOutputfile()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->out('test-1920x1200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-1920x1200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function removeProfile()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->removeProfile('iptc')
            ->out('test-1920x1200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' +profile iptc '.escapeshellarg('./test-1920x1200.png'), 6);
        $this->assertEquals($expected, $actual);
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
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -density 72x72 '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function densityWithResample()
    {
        $this->expectException(BadMethodCallException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->resample(200, 200, 72, 72)
            ->density()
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
    public function profile()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->profile($this->testDataPath.'/sRGB_Color_Space_Profile.icm')
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -profile '.TestHelper::escapePath($this->testDataPath.'/sRGB_Color_Space_Profile.icm').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function profileWithInvalidPath()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->profile($this->testDataPath.'/RGB_Color_Space_Profile.icm')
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
    public function changeProfile()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->changeProfile($this->testDataPath.'/sRGB_Color_Space_Profile.icm', $this->testDataPath.'/sRGB_Color_Space_Profile.icm')
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -profile '.TestHelper::escapePath($this->testDataPath.'/sRGB_Color_Space_Profile.icm').'   -profile '.TestHelper::escapePath($this->testDataPath.'/sRGB_Color_Space_Profile.icm').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function changeProfileTwice()
    {
        $this->expectException(BadMethodCallException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->changeProfile($this->testDataPath.'/sRGB_Color_Space_Profile.icm', $this->testDataPath.'/sRGB_Color_Space_Profile.icm')
            ->changeProfile($this->testDataPath.'/sRGB_Color_Space_Profile.icm', $this->testDataPath.'/_data/sRGB_Color_Space_Profile.icm')
            ->out('test-200x200.png')
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function changeProfileInvalidNewProfile()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->changeProfile($this->testDataPath.'/sRGB_Color_Space_Profile.icm', $this->testDataPath.'/RGB_Color_Space_Profile.icm')
            ->out('test-200x200.png')
            ->getCommand();
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function changeProfileInvalidOldProfile()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->changeProfile($this->testDataPath.'/RGB_Color_Space_Profile.icm', $this->testDataPath.'/sRGB_Color_Space_Profile.icm')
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
    public function gravity()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->out('test-200x200.png')
            ->gravity('center')
            ->getCommand();
        $input = TestHelper::escapePath($this->testDataPath.'/demo.jpg');
        $output = escapeshellarg('./test-200x200.png');
        // ImageMagick 7 processes arguments in order, so settings follow the input file
        $arguments = TestHelper::getImageMagickVersion(PATH_TO_IMAGEMAGICK) >= 7
            ? $input.' -gravity center '.$output
            : '-gravity center '.$input.' '.$output;
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', $arguments);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     * 
     */
    #[Test]
    public function gravityTwice()
    {
        $this->expectException(BadMethodCallException::class);
        $karla = new Karla(PATH_TO_IMAGEMAGICK);
        $karla->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->gravity('center')
            ->gravity('center')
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
        $object = clone (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert();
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
        $command = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->out('test-1920x1200.png')
            ->getCommand();
        $this->assertNotNull($command);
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
     */
    #[Test]
    public function executeWithResultReturnsCommandResult()
    {
        $outputFile = sys_get_temp_dir() . '/karla-test-executeWithResult.jpg';
        $result = (new Karla(PATH_TO_IMAGEMAGICK))->convert()
            ->in($this->testDataPath . '/demo.jpg')
            ->out($outputFile)
            ->executeWithResult();
        $this->assertInstanceOf(\Karla\CommandResult::class, $result);
        $this->assertTrue($result->isSuccess());
        if (file_exists($outputFile)) {
            unlink($outputFile);
        }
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
        $this->assertInstanceOf('Karla\Program\Convert', (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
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
        $this->assertTrue((new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->validProgram('convert'));
        $this->assertFalse((new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->validProgram('git'));
    }

    /**
     * Test
     *
     *
     * 
     */
    #[Test]
    public function rotate()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->rotate(- 45, 'gray')
            ->out('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', '-rotate "-45"  -background gray '.TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test
     *
     *
     *
     */
    #[Test]
    public function rotateTwice()
    {
        $this->expectException(BadMethodCallException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->in($this->testDataPath.'/demo.jpg')
            ->rotate(- 45, 'gray')
            ->rotate(- 45, 'gray')
            ->out('test-200x200.png')
            ->getCommand();
    }

    /**
     * Test that file paths with spaces are properly escaped using escapeshellarg()
     *
     *
     *
     */
    #[Test]
    public function inputfileWithSpacesIsEscaped()
    {
        $tempDir = sys_get_temp_dir() . '/karla-security-test';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }
        $tempFile = $tempDir . '/demo file.jpg';
        copy($this->testDataPath . '/demo.jpg', $tempFile);

        try {
            $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
                ->in($tempFile)
                ->out('test-output.png')
                ->getCommand();
            $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($tempFile).' '.escapeshellarg('./test-output.png'), 6);
            $this->assertEquals($expected, $actual);
            $this->assertStringContainsString(TestHelper::escapePath($tempFile), $actual);
        } finally {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
            if (is_dir($tempDir)) {
                rmdir($tempDir);
            }
        }
    }

    /**
     * Test that output file paths with spaces are properly escaped using escapeshellarg()
     *
     *
     *
     */
    #[Test]
    public function outputfileWithSpacesIsEscaped()
    {
        $tempOutputDir = sys_get_temp_dir() . '/karla-output-test';
        if (! is_dir($tempOutputDir)) {
            mkdir($tempOutputDir, 0777, true);
        }

        try {
            $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
                ->in($this->testDataPath . '/demo.jpg')
                ->out($tempOutputDir . '/output file.png')
                ->getCommand();
            $expectedOutputPath = $tempOutputDir . '/output file.png';
            $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg($expectedOutputPath), 6);
            $this->assertEquals($expected, $actual);
            $this->assertStringContainsString(escapeshellarg($expectedOutputPath), $actual);
        } finally {
            if (is_dir($tempOutputDir)) {
                rmdir($tempOutputDir);
            }
        }
    }

    /**
     * Test that input() method works identically to in()
     *
     */
    #[Test]
    public function inputMethodWorksLikeIn()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->output('test-1920x1200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-1920x1200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test that input() throws InvalidArgumentException for non-existent file
     *
     */
    #[Test]
    public function inputMethodThrowsOnInvalidFile()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/nonexistent.jpg')
            ->getCommand();
    }

    /**
     * Test that output() throws InvalidArgumentException for non-existent directory
     *
     */
    #[Test]
    public function outputMethodThrowsOnInvalidPath()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->output('/nowhere/test-1920x1200.png')
            ->getCommand();
    }

    /**
     * Test that input() and output() can be mixed with in() and out()
     *
     */
    #[Test]
    public function inputAndOutputCanMixWithInAndOut()
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->out('test-1920x1200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' '.escapeshellarg('./test-1920x1200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test that the input path is rejected when it contains a null byte.
     *
     */
    #[Test]
    public function inputWithNullByte(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK))->convert()->input($this->testDataPath."/demo.jpg\0.png");
    }

    /**
     * Test that the output path is rejected when it contains a null byte.
     *
     */
    #[Test]
    public function outputWithNullByte(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Karla(PATH_TO_IMAGEMAGICK))->convert()->output(sys_get_temp_dir()."/out\0dir/test.png");
    }

    /**
     * Test that the output folder must exist.
     *
     */
    #[Test]
    public function outputToMissingFolder(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('could not be located');
        (new Karla(PATH_TO_IMAGEMAGICK))->convert()->output(sys_get_temp_dir().'/karla-missing-'.uniqid().'/test.png');
    }

    /**
     * Test that the output folder must be writable.
     *
     */
    #[Test]
    public function outputToReadOnlyFolder(): void
    {
        $folder = sys_get_temp_dir().'/karla-readonly-'.uniqid();
        mkdir($folder);
        chmod($folder, 0555);
        try {
            if (is_writable($folder)) {
                $this->markTestSkipped('Permissions are not enforced here (Windows or running as root).');
            }
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('is not writable');
            (new Karla(PATH_TO_IMAGEMAGICK))->convert()->output($folder.'/test.png');
        } finally {
            chmod($folder, 0755);
            rmdir($folder);
        }
    }

    /**
     * Test that raw() can add an output option, which follows the input file.
     *
     */
    #[Test]
    public function rawAsOutputOption(): void
    {
        $actual = (new Karla(PATH_TO_IMAGEMAGICK, null, 6))->convert()
            ->input($this->testDataPath.'/demo.jpg')
            ->raw('-strip', false)
            ->output('test-200x200.png')
            ->getCommand();
        $expected = TestHelper::buildExpectedCommand(PATH_TO_IMAGEMAGICK, 'convert', TestHelper::escapePath($this->testDataPath.'/demo.jpg').' -strip '.escapeshellarg('./test-200x200.png'), 6);
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test that a program needs a bin path.
     *
     */
    #[Test]
    public function constructWithoutBinPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new \Karla\Program\Convert('', 'convert');
    }

    /**
     * Test that a program needs a binary name.
     *
     */
    #[Test]
    public function constructWithoutBinary(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new \Karla\Program\Convert('/usr/bin/', '');
    }
}
