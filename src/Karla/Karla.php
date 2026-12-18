<?php

/**
 * Karla Imagemagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2010-06-05
 */

declare(strict_types=1);

namespace Karla;

use Karla\Exception\InvalidArgumentException;
use Karla\Exception\RuntimeException;

/**
 * Karla core class
 */
class Karla
{
    /** Path to imagemagick binary */
    private string $binPath;

    /** Cache controller */
    private Cache|null $cache;

    /** ImageMagick major version */
    private int|null $version = null;

    /**
     * Get an instance of Karla.
     *
     * @param string $binPath Path to ImageMagick binaries (optional)
     * @param Cache|null $cache Cache controller (optional)
     * @param int|null $version ImageMagick major version (optional, skips auto-detection when provided)
     *
     * @deprecated Since 1.2.0, use `new Karla($binPath, $cache, $version)` instead. Will be removed in 2.0.0.
     *
     * @throws \RuntimeException
     */
    #[\Deprecated('use new Karla($binPath, $cache, $version) instead', since: '1.2.0')]
    public static function perform(
        string $binPath = '/opt/local/bin/',
        Cache|null $cache = null,
        int|null $version = null
    ): Karla {
        try {
            return new self($binPath, $cache, $version);
        } catch (\InvalidArgumentException $e) {
            throw new RuntimeException($e->getMessage() . ' (' . $binPath . ')', 0, $e);
        }
    }

    /**
     * Construct a new Karla object.
     *
     * @param string $binPath Path to ImageMagick binaries
     * @param Cache|null $cache Cache controller
     * @param int|null $version ImageMagick major version (optional, skips auto-detection when provided)
     *
     * @throws \InvalidArgumentException if path for ImageMagick is invalid
     */
    public function __construct(string $binPath, Cache|null $cache = null, int|null $version = null)
    {
        if (! file_exists($binPath)) {
            throw new InvalidArgumentException('Bin path not found');
        }

        if ($version !== null) {
            $this->version = $version;
        } else {
            $this->detectVersion($binPath);
        }

        // Set binPath appropriately for the OS
        if (Platform::isWindows()) {
            // On Windows, just use the direct path
            $this->binPath = rtrim($binPath, '/\\') . '/';
        } else {
            // On Unix, put the bin path first on PATH, so its binaries win over any other ImageMagick on PATH and
            // ImageMagick still finds helper programs (such as Ghostscript) installed next to it. Quoted, so a path
            // with spaces stays one entry.
            $this->binPath = 'export PATH=' . escapeshellarg($binPath) . ':"$PATH";';
        }

        $this->cache = $cache;
    }

    /**
     * Detect the installed ImageMagick version and set $this->version.
     *
     * Results are cached statically per bin path to avoid repeated shell_exec calls.
     *
     * @param string $binPath Path to ImageMagick binaries
     *
     * @throws \InvalidArgumentException if ImageMagick cannot be located at the given path
     */
    private function detectVersion(string $binPath): void
    {
        // ImageMagick 7 has magick; ImageMagick 6 only convert. Skip anything else named that way, such as Windows'
        // own convert.exe.
        foreach (['magick' => 7, 'convert' => 6] as $name => $defaultVersion) {
            $binary = $binPath . Platform::getBinary($name);
            if (! file_exists($binary)) {
                continue;
            }
            $output = shell_exec(escapeshellarg($binary) . ' -version');
            if (! is_string($output) || stripos($output, 'ImageMagick') === false) {
                continue;
            }
            $this->version = preg_match('/ImageMagick (\d+)/', $output, $matches) === 1
                ? (int) $matches[1]
                : $defaultVersion;

            return;
        }

        throw new InvalidArgumentException('ImageMagick could not be located at specified path');
    }

    /**
     * Run a raw ImageMagick command
     *
     * Karla was never intended to wrap all of the functionality of ImageMagick
     * and likely never will, you will from time to time need to write arguments
     * to ImageMagick like you would have done directly in the console.
     *
     * @param string $program ImageMagick tool to use
     * @param string $arguments Arguments for the tool
     *
     * @throws \InvalidArgumentException if you try to run a non ImageMagick program
     */
    public function raw(string $program, string $arguments = ""): string
    {
        if (! Program\ImageMagick::validProgram($program)) {
            throw new InvalidArgumentException("'" . $program . "' is not an ImageMagick program");
        }
        $bin = Platform::getBinary($program);
        // For ImageMagick 7+, prepend with magick command
        if ($this->version !== null && $this->version >= 7) {
            $magickBin = Platform::getBinary(Program\ImageMagick::IMAGEMAGICK_MAGICK);
            $magick = Platform::getExecutable($this->binPath, $magickBin);
            $result = shell_exec($magick . ' ' . $program . ' ' . $arguments);
        } else {
            $result = shell_exec(Platform::getExecutable($this->binPath, $bin) . ' ' . $arguments);
        }

        return $result !== null && $result !== false ? $result : '';
    }

    /**
     * Start a convert operation
     */
    public function convert(): Program\Convert
    {
        $bin = Platform::getBinary(Program\ImageMagick::IMAGEMAGICK_CONVERT);

        return new Program\Convert($this->binPath, $bin, $this->cache, $this->version);
    }

    /**
     * Start an identify operation
     */
    public function identify(): Program\Identify
    {
        $bin = Platform::getBinary(Program\ImageMagick::IMAGEMAGICK_IDENTIFY);

        return new Program\Identify($this->binPath, $bin, $this->cache, $this->version);
    }

    /**
     * Start a composite operation
     */
    public function composite(): Program\Composite
    {
        $bin = Platform::getBinary(Program\ImageMagick::IMAGEMAGICK_COMPOSITE);

        return new Program\Composite($this->binPath, $bin, $this->cache, $this->version);
    }
}
