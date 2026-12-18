<?php

declare(strict_types=1);

namespace Karla\Tests;

use Karla\Command;
use Karla\Karla;
use Karla\Tests\Support\FakeProcessRunner;
use Karla\Tool;
use Karla\Version;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base class for all Karla tests: fixtures, a per-test temp folder, and a Karla instance with a fake runner.
 */
abstract class TestCase extends PHPUnitTestCase
{
    /** Folder Karla is pointed at in unit tests; it only has to exist, as the fake runner runs nothing */
    protected const BIN_PATH = __DIR__ . '/fixtures';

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
     * A Karla instance for an ImageMagick version that runs nothing: the fake runner records the commands.
     */
    protected static function karlaFor(Version $version, ?FakeProcessRunner $runner = null): Karla
    {
        return new Karla(self::BIN_PATH, $version, $runner ?? new FakeProcessRunner());
    }

    /**
     * Assert a command's arguments after the tool, which differs per version (convert vs magick).
     *
     * @param list<string> $arguments
     */
    protected static function assertArguments(Version $version, Tool $tool, array $arguments, Command $command): void
    {
        self::assertSame([...$version->tool(self::BIN_PATH, $tool), ...$arguments], $command->arguments);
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
