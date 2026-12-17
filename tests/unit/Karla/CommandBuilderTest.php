<?php

/**
 * CommandBuilder Test file
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-03-26
 */

use Karla\CommandBuilder;
use PHPUnit\Framework\Attributes\Test;
use Karla\Platform;
use Karla\Query;

/**
 * CommandBuilder Test class
 *
 * These tests exercise CommandBuilder in isolation — no ImageMagick installation
 * is required.
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class CommandBuilderTest extends PHPUnit\Framework\TestCase
{
    /**
     * Shared bin path used in every test (mirrors what Karla sets per platform)
     *
     * @var string
     */
    private string $binPath;

    /**
     * Use a Windows install path with a space so quoting is exercised there.
     */
    protected function setUp(): void
    {
        $this->binPath = Platform::isWindows() ? 'C:/Program Files/ImageMagick/' : 'export PATH=$PATH:/usr/bin/;';
    }

    /**
     * Helper: expected invocation of a binary (the full path is quoted on Windows).
     */
    private function exe(string $binary): string
    {
        return Platform::isWindows() ? '"' . $this->binPath . $binary . '"' : $this->binPath . $binary;
    }

    /**
     * Helper: create a fresh Query with optional input/output options.
     *
     * @param array<string> $inputOptions
     * @param array<string> $outputOptions
     */
    private function makeQuery(array $inputOptions = [], array $outputOptions = []): Query
    {
        $query = new Query();
        foreach ($inputOptions as $opt) {
            $query->setInputOption($opt);
        }
        foreach ($outputOptions as $opt) {
            $query->setOutputOption($opt);
        }
        return $query;
    }

    /**
     * Test
     *
     */
    #[Test]
    public function buildConvertIM6NoOptions(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'convert', 6);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe('convert') . ' ' . $inputFile . ' ' . $outputFile,
            $command
        );
    }

    /**
     * Test
     *
     */
    #[Test]
    public function buildConvertIM6WithInputOptions(): void
    {
        $query = $this->makeQuery(['-density 72x72']);
        $builder = new CommandBuilder($query, $this->binPath, 'convert', 6);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe('convert') . ' -density 72x72 ' . $inputFile . ' ' . $outputFile,
            $command
        );
    }

    /**
     * Test
     *
     */
    #[Test]
    public function buildConvertIM6WithOutputOptions(): void
    {
        $query = $this->makeQuery([], ['-quality 85']);
        $builder = new CommandBuilder($query, $this->binPath, 'convert', 6);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe('convert') . ' ' . $inputFile . ' -quality 85 ' . $outputFile,
            $command
        );
    }

    /**
     * Test
     *
     */
    #[Test]
    public function buildConvertIM6WithBothOptions(): void
    {
        $query = $this->makeQuery(['-density 72x72'], ['-quality 85']);
        $builder = new CommandBuilder($query, $this->binPath, 'convert', 6);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe('convert') . ' -density 72x72 ' . $inputFile . ' -quality 85 ' . $outputFile,
            $command
        );
    }

    /**
     * Test — ImageMagick 7 uses the unified "magick" binary for convert.
     *
     */
    #[Test]
    public function buildConvertIM7NoOptions(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'convert', 7);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $magickBin = Platform::getBinary('magick');
        $this->assertEquals(
            $this->exe($magickBin) . ' ' . $inputFile . ' ' . $outputFile,
            $command
        );
    }

    /**
     * Test — IM7 only applies operators to images already read, so they must follow the input file.
     *
     */
    #[Test]
    public function buildConvertIM7MovesOperatorsAfterInput(): void
    {
        $query = $this->makeQuery([' -flip', ' -resize 100x100\>'], ['-quality 85']);
        $builder = new CommandBuilder($query, $this->binPath, 'convert', 7);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe(Platform::getBinary('magick')) . ' ' . $inputFile . ' -flip  -resize 100x100\> -quality 85 ' . $outputFile,
            $command
        );
    }

    /**
     * Test — IM7 keeps read settings before the input, and puts image settings before operators,
     * as IM6 applies them regardless of position (e.g. the colour -rotate fills corners with).
     *
     */
    #[Test]
    public function buildConvertIM7OrdersSettingsBeforeOperators(): void
    {
        $query = $this->makeQuery([' -rotate "-45"', ' -background gray', ' -density 300x300', ' -size 10x10 ']);
        $builder = new CommandBuilder($query, $this->binPath, 'convert', 7);
        $inputFile  = escapeshellarg('/tmp/input.pdf');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe(Platform::getBinary('magick')) . ' -density 300x300  -size 10x10 ' . $inputFile
                . ' -background gray  -rotate "-45" ' . $outputFile,
            $command
        );
    }

    /**
     * Test — IM6 keeps every input option before the input file.
     *
     */
    #[Test]
    public function buildConvertIM6KeepsOperatorsBeforeInput(): void
    {
        $query = $this->makeQuery([' -rotate "-45"', ' -background gray']);
        $builder = new CommandBuilder($query, $this->binPath, 'convert', 6);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe('convert') . ' -rotate "-45"  -background gray ' . $inputFile . ' ' . $outputFile,
            $command
        );
    }

    /**
     * Test — IM7 identify uses "magick identify".
     *
     */
    #[Test]
    public function buildIdentifyIM7NoOptions(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'identify', 7);
        $inputFile = escapeshellarg('/tmp/input.jpg');

        $command = $builder->setInput($inputFile)->build();

        $magickBin = Platform::getBinary('magick');
        $this->assertEquals(
            $this->exe($magickBin) . ' identify ' . $inputFile,
            $command
        );
    }

    /**
     * Test — IM6 identify.
     *
     */
    #[Test]
    public function buildIdentifyIM6NoOptions(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'identify', 6);
        $inputFile = escapeshellarg('/tmp/input.jpg');

        $command = $builder->setInput($inputFile)->build();

        $this->assertEquals(
            $this->exe('identify') . ' ' . $inputFile,
            $command
        );
    }

    /**
     * Test — IM6 identify with input option.
     *
     */
    #[Test]
    public function buildIdentifyIM6WithInputOption(): void
    {
        $query = $this->makeQuery(['-verbose']);
        $builder = new CommandBuilder($query, $this->binPath, 'identify', 6);
        $inputFile = escapeshellarg('/tmp/input.jpg');

        $command = $builder->setInput($inputFile)->build();

        $this->assertEquals(
            $this->exe('identify') . ' -verbose ' . $inputFile,
            $command
        );
    }

    /**
     * Test — null version falls back to the legacy binary.
     *
     */
    #[Test]
    public function buildWithNullVersionUsesLegacyBinary(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'convert', null);
        $inputFile  = escapeshellarg('/tmp/input.jpg');
        $outputFile = escapeshellarg('/tmp/output.png');

        $command = $builder->setInput($inputFile)->setOutput($outputFile)->build();

        $this->assertEquals(
            $this->exe('convert') . ' ' . $inputFile . ' ' . $outputFile,
            $command
        );
    }

    /**
     * Test — build() without setting input or output still returns a valid string.
     *
     */
    #[Test]
    public function buildWithNoFilesReturnsBaseCommand(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'convert', 6);

        $command = $builder->build();

        $this->assertEquals($this->exe('convert'), $command);
    }

    /**
     * Test — setInput() and setOutput() return the builder for fluent chaining.
     *
     */
    #[Test]
    public function setInputAndSetOutputReturnSelf(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'convert', 6);

        $this->assertSame($builder, $builder->setInput('foo'));
        $this->assertSame($builder, $builder->setOutput('bar'));
    }

    /**
     * Test — IM7 composite uses "magick composite".
     *
     */
    #[Test]
    public function buildCompositeIM7(): void
    {
        $builder = new CommandBuilder($this->makeQuery(), $this->binPath, 'composite', 7);

        $command = $builder->build();

        $magickBin = Platform::getBinary('magick');
        $this->assertEquals(
            $this->exe($magickBin) . ' composite',
            $command
        );
    }
}
