<?php

declare(strict_types=1);

namespace Karla\Tests;

use Karla\Cache;
use Karla\Karla;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base class for all Karla tests: fixtures, a per-test temp folder and command assertions.
 */
abstract class TestCase extends PHPUnitTestCase
{
    private ?string $tempDir = null;

    protected function tearDown(): void
    {
        if ($this->tempDir !== null) {
            self::removeDirectory($this->tempDir);
            $this->tempDir = null;
        }
        parent::tearDown();
    }

    /**
     * Absolute path of a file in tests/fixtures/.
     */
    protected static function fixture(string $name): string
    {
        $path = realpath(__DIR__ . '/fixtures/' . $name);
        if ($path === false) {
            throw new \LogicException('Missing fixture: ' . $name);
        }

        return $path;
    }

    /**
     * A folder for this test's files, removed after the test.
     *
     * The path is resolved, because Karla resolves input paths (on macOS the temp folder is a symlink).
     */
    protected function tempDir(): string
    {
        if ($this->tempDir === null) {
            $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'karla-test-' . bin2hex(random_bytes(6));
            mkdir($dir);
            $this->tempDir = realpath($dir) ?: $dir;
        }

        return $this->tempDir;
    }

    /**
     * A Karla instance pinned to an ImageMagick version, for building commands without ImageMagick installed.
     */
    protected static function karlaFor(int $version, ?Cache $cache = null): Karla
    {
        // The bin path only has to exist: nothing is executed
        return new Karla(__DIR__ . '/fixtures', $cache, $version);
    }

    /**
     * Assert that a command runs the expected ImageMagick program with the expected arguments.
     *
     * The bin path prefix differs per platform (an exported PATH on Unix, a quoted path on Windows), so only the
     * program and the arguments are compared.
     *
     * @param string $program 'convert', 'identify' or 'composite'
     */
    protected static function assertCommand(int $version, string $program, string $arguments, string $command): void
    {
        // ImageMagick 7 runs everything through magick: "magick" for convert, "magick identify" for the others
        $binary = $version >= 7 ? 'magick' : $program;
        $subcommand = $version >= 7 && $program !== 'convert' ? ' ' . $program : '';
        $suffix = $arguments === '' ? '' : ' ' . preg_quote($arguments, '#');

        self::assertMatchesRegularExpression(
            '#[/;\\\\]' . $binary . '(?:\.exe)?"?' . $subcommand . $suffix . '$#',
            $command
        );
    }

    /**
     * Escaped path of the demo image, as it appears in commands.
     */
    protected static function demoImage(): string
    {
        return escapeshellarg(self::fixture('demo.jpg'));
    }

    private static function removeDirectory(string $dir): void
    {
        @chmod($dir, 0755);
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && ! is_link($path)) {
                self::removeDirectory($path);
                continue;
            }
            // Windows can't delete read-only files
            @chmod($path, 0644);
            unlink($path);
        }
        rmdir($dir);
    }
}
