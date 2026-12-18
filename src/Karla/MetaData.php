<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2012-04-05
 */

declare(strict_types=1);

namespace Karla;

/**
 * Class for wrapping image metadata
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class MetaData extends \SplFileInfo
{
    /**
     * Raw image info
     *
     * @var array<string>
     */
    private array $verboseImageinfo = [];

    /**
     * Raw image info
     *
     * @var array<string, string>
     */
    private array $imageinfo = [];

    /**
     * The image format.
     *
     * @var string
     */
    private string $format = '';

    /**
     * The image depth.
     *
     * @var int
     */
    private int $depth = 0;

    /**
     * The image colorspace.
     *
     * @var string
     */
    private string $colorspace = '';

    /**
     * The image geometry
     *
     * @var array<int>
     */
    private array $geometry = [];

    /**
     * The image resolution
     *
     * @var array<int>
     */
    private array $resolution = [];

    /**
     * The resolution unit is measured in Pixels Per Inch
     *
     * @var bool
     */
    private bool $isPpi = false;

    /**
     * The resolution unit is measured in Pixels Per Centimeter
     *
     * @var bool
     */
    private bool $isPpc = false;

    /**
     * Are we scanning in verbose output from identify
     *
     * @var bool
     */
    private bool $verbose = false;

    /**
     * Construct a new image file.
     *
     * @param string $imageinfo Image info as string
     * @param bool $verbose Should input be parsed as verbose
     */
    public function __construct(string $imageinfo, bool $verbose = false)
    {
        $this->verbose = $verbose;
        if ($this->verbose) {
            $this->verboseImageinfo = explode("\n", $imageinfo);
            $this->parseFileformat();
            $this->parseGeometry();
            $this->parseResolution();
            $this->parseUnits();
            $this->parseDepth();
            $this->parseColorspace();
            parent::__construct($this->parseFilename());
        } else {
            // "<file> <format> <size> <page geometry> <depth> <colorspace> ...". Match from the format onwards, as the
            // file name may contain spaces.
            $info = [];
            preg_match('/^(.*) (\S+) (\d+x\d+) (\d+x\d+[+-]\d+[+-]\d+) (\S+) (\S+)/', $imageinfo, $info);
            $this->imageinfo['Image'] = $info[1] ?? '';
            $this->imageinfo['Format'] = $info[2] ?? '';
            $this->imageinfo['Geometry'] = $info[4] ?? '';
            $this->imageinfo['Depth'] = $info[5] ?? '';
            $this->imageinfo['Colorspace'] = $info[6] ?? '';
            $this->imageinfo['Resolution'] = 'x';
            $this->imageinfo['Units'] = '';
            $this->parseFileformat();
            $this->parseGeometry();
            $this->parseResolution();
            $this->parseUnits();
            $this->parseDepth();
            $this->parseColorspace();
            parent::__construct($this->parseFilename());
        }
    }

    /**
     * Get the image resolution.
     * If the resolution is in ppc we convert it to ppi
     *
     * @return array<int>
     */
    private function getResolution(): array
    {
        if ($this->verbose) {
            if ($this->isPpc) {
                // Here we convert to ppi
                $this->resolution = array(
                    $this->ppc2ppi($this->resolution[0]),
                    $this->ppc2ppi($this->resolution[1])
                );
                $this->isPpc = false;
                $this->isPpi = true;
            }
        } else {
            $this->resolution = array();
        }

        return $this->resolution;
    }

    /**
     * Get the resolution height.
     */
    public function getResolutionHeight(): int|null
    {
        $res = $this->getResolution();
        return isset($res[1]) ? (int) $res[1] : null;
    }

    /**
     * Get the resolution width.
     */
    public function getResolutionWidth(): int|null
    {
        $res = $this->getResolution();

        return isset($res[0]) ? (int) $res[0] : null;
    }

    /**
     * Get file format
     */
    public function getFormat(): string
    {
        return $this->format;
    }

    /**
     * Get image depth
     */
    public function getDepth(): int
    {
        return $this->depth;
    }

    /**
     * Get colorspace
     */
    public function getColorspace(): string
    {
        return $this->colorspace;
    }

    /**
     * Get the image geometry
     *
     * @return array<int>
     */
    public function getGeometry(): array
    {
        return $this->geometry;
    }

    /**
     * Get the image height
     */
    public function getHeight(): int
    {
        return (int) $this->geometry[1];
    }

    /**
     * Get the image width
     */
    public function getWidth(): int
    {
        return (int) $this->geometry[0];
    }

    /**
     * List the raw image information as an unordered list
     */
    public function listRaw(): string
    {
        $output = array();
        $output[] = "<ul>";
        $list = $this->verbose ? $this->verboseImageinfo : $this->imageinfo;
        foreach ($list as $key => $line) {
            if ($this->verbose) {
                $output[] = "<li>" . $line . "</li>";
            } else {
                $output[] = "<li>" . $key . ' : ' . $line . "</li>";
            }
        }
        $output[] = "<ul>";

        return implode("\n", $output);
    }

    /**
     * Search for the name of the file
     */
    private function parseFilename(): string
    {
        if (! $this->verbose) {
            return $this->parse('Image');
        }

        // ImageMagick 6 prints "Image: <file>"; ImageMagick 7 prints "Image:" and the name under "Filename:"
        return $this->parseVerbose('Image') ?: $this->parseVerbose('Filename');
    }

    /**
     * Search for file format
     */
    private function parseFileformat(): void
    {
        $format = $this->verbose ? $this->parseVerbose('Format') : $this->parse('Format');
        $matches = [];
        preg_match("/^[\s]*[A-Z0-9]+/", $format, $matches);
        if (count($matches) == 1) {
            $this->format = strtolower(trim($matches[0]));
        }
    }

    /**
     * Search for image geometry
     *
     * @todo output not sanitized yet
     */
    private function parseGeometry(): void
    {
        $geometry = $this->verbose ? $this->parseVerbose('Geometry') : $this->parse('Geometry');
        $matches = [];
        preg_match("/^[0-9]*x[0-9]*/", $geometry, $matches);
        if (isset($matches[0])) {
            $this->geometry = array_map('intval', explode("x", $matches[0]));
        }
    }

    /**
     * Search for image colorspace
     */
    private function parseColorspace(): void
    {
        $colorspace = $this->verbose ? $this->parseVerbose('Colorspace') : $this->parse('Colorspace');
        $matches = [];
        preg_match("/^[a-zA-Z0-9]*/", $colorspace, $matches);
        $this->colorspace = isset($matches[0]) ? strtolower(trim($matches[0])) : '';
    }

    /**
     * Search for image depth
     */
    private function parseDepth(): void
    {
        $depth = $this->verbose ? $this->parseVerbose('Depth') : $this->parse('Depth');
        $matches = [];
        preg_match("/^[0-9]*/", $depth, $matches);
        $this->depth = isset($matches[0]) ? (int) $matches[0] : 0;
    }

    /**
     * Search for image resolution
     */
    private function parseResolution(): void
    {
        $resolution = $this->verbose ? $this->parseVerbose('Resolution') : $this->parse('Resolution');
        // Images without a resolution have no Resolution line
        $this->resolution = $resolution === '' ? [] : array_map('intval', explode("x", $resolution));
    }

    /**
     * Parse the image info array for the search line and
     * return it for further processing
     *
     * @param string $search Search string
     */
    private function parseVerbose(string $search): string
    {
        foreach ($this->verboseImageinfo as $line) {
            if (preg_match("/^" . $search . ":/", trim($line))) {
                return trim(str_replace($search . ':', '', $line));
            }
        }
        return '';
    }

    /**
     * Parse the image info string for the search line and
     * return it for further processing
     *
     * @param string $search Search string
     */
    private function parse(string $search): string
    {
        return $this->imageinfo[$search];
    }

    /**
     * Search for print unit.
     *
     * If not found we default to Pixels Per Inch.
     */
    private function parseUnits(): void
    {
        $units = $this->verbose ? $this->parseVerbose('Units') : $this->parse('Units');
        switch ($units) {
            case 'PixelsPerCentimeter':
                $this->isPpc = true;
                $this->isPpi = false;
                break;

            case 'PixelsPerInch':
                $this->isPpc = false;
                $this->isPpi = true;
                break;

            case 'Undefined':
                $this->isPpc = false;
                $this->isPpi = true;
                break;

            default:
                $this->isPpc = false;
                $this->isPpi = true;
                break;
        }
    }

    /**
     * Get the resolution unit
     */
    public function getUnit(): string
    {
        if ($this->isPpi) {
            return 'Pixels Per Inch';
        } else {
            return 'Pixels Per Centimeter';
        }
    }

    /**
     * Get hash of file
     *
     * @param string $hash Name of hash algorithm to use; default is md5
     */
    public function getHash(string $hash = 'md5'): string
    {
        if ($hash == 'md5') {
            $result = md5_file($this->getPathname());
            if ($result === false) {
                throw new \RuntimeException('Failed to calculate hash for file: ' . $this->getPathname());
            }
            return $result;
        } else {
            throw new \InvalidArgumentException($hash . ' is not a supported hash algorithm');
        }
    }

    /**
     * Convert Pixels Per Centimeter (ppc) to Pixels Per Inch (ppi)
     *
     * @param int $value Input value
     */
    private function ppc2ppi(int $value): int
    {
        // There are 2.54 centimetres in an inch, so an inch holds 2.54 times as many pixels
        return (int) round($value * 2.54);
    }
}
