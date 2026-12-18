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

namespace Karla\Program;

use InvalidArgumentException;
use RuntimeException;
use Karla\Action\Dissolve;
use Karla\Action\Gravity;
use Karla\CommandBuilder;
use Karla\PathValidator;
use Karla\Platform;

/**
 * Class for wrapping ImageMagicks composite tool, which places a change image on top of a base image
 *
 * <code>
 * $karla->composite()
 *     ->changefile('logo.png')
 *     ->basefile('photo.jpg')
 *     ->gravity('southeast')
 *     ->dissolve(50)
 *     ->outputfile('photo-with-logo.jpg')
 *     ->execute();
 * </code>
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class Composite extends ImageMagick
{
    /**
     * Escaped path of the image placed on top
     */
    private string $changeFile = '';

    /**
     * Escaped path of the image underneath
     */
    private string $baseFile = '';

    /**
     * Path of the image to write
     */
    private string $outputFile = '';

    /**
     * Set the image underneath
     *
     * @param string $filePath Path to an existing image
     *
     * @throws InvalidArgumentException If the path contains a null byte or the file doesn't exist
     */
    public function basefile(string $filePath): self
    {
        $this->baseFile = $this->inputFile($filePath);
        return $this;
    }

    /**
     * Set the image placed on top of the base image
     *
     * @param string $filePath Path to an existing image
     *
     * @throws InvalidArgumentException If the path contains a null byte or the file doesn't exist
     */
    public function changefile(string $filePath): self
    {
        $this->changeFile = $this->inputFile($filePath);
        return $this;
    }

    /**
     * Set the image to write
     *
     * @param string $filePath Path of the output image; its folder must exist and be writable
     *
     * @throws InvalidArgumentException If the path contains a null byte or its folder is missing or not writable
     */
    public function outputfile(string $filePath): self
    {
        if (str_contains($filePath, "\0")) {
            throw new InvalidArgumentException('Path contains null bytes');
        }
        $folder = dirname($filePath);
        if (! is_dir($folder)) {
            throw new InvalidArgumentException('The output folder (' . $folder . ') could not be located.');
        }
        if (! is_writable($folder)) {
            throw new InvalidArgumentException('The output folder (' . $folder . ') is not writable.');
        }
        $this->outputFile = $filePath;
        return $this;
    }

    /**
     * Where to place the change image on the base image
     *
     * @param string $gravity A gravity ImageMagick knows, such as center or southeast
     *
     * @throws InvalidArgumentException If ImageMagick doesn't know the gravity
     * @throws \BadMethodCallException If the gravity is already set
     */
    public function gravity(string $gravity): self
    {
        $this->setQuery((new Gravity($this, $gravity))->perform($this->getQuery()));
        return $this;
    }

    /**
     * Blend the change image into the base image
     *
     * @param int $percent Opacity of the change image, from 0 (invisible) to 100 (opaque)
     *
     * @throws InvalidArgumentException If the percentage is not between 0 and 100
     * @throws \BadMethodCallException If dissolve is already set
     */
    public function dissolve(int $percent): self
    {
        $this->setQuery((new Dissolve($percent))->perform($this->getQuery()));
        return $this;
    }

    /**
     * Raw arguments directly to ImageMagick
     *
     * @param string $arguments Arguments
     * @param bool $input Defaults to an input option, use false to use it as an output option
     *
     * @see ImageMagick::raw()
     */
    public function raw(string $arguments, bool $input = true): self
    {
        parent::raw($arguments, $input);
        return $this;
    }

    /**
     * Get the command to run: base image, change image, options, -composite, output image
     *
     * @throws RuntimeException If the change, base or output image is not set
     *
     * @see ImageMagick::getCommand()
     */
    public function getCommand(): string
    {
        $files = ['change' => $this->changeFile, 'base' => $this->baseFile, 'output' => $this->outputFile];
        foreach ($files as $name => $file) {
            if ($file === '') {
                throw new RuntimeException('Can not perform composite without a ' . $name . ' image');
            }
        }

        // Use convert's -composite operator rather than the composite tool: since ImageMagick 7.1.2-37,
        // "magick composite" swaps the change and base images (ImageMagick issue #9212). The operator takes the base
        // image first and works the same on ImageMagick 6 (convert) and 7 (magick).
        $query = clone $this->getQuery();
        $query->setOutputOption('-composite');

        $convert = Platform::getBinary(self::IMAGEMAGICK_CONVERT);

        return (new CommandBuilder($query, $this->binPath, $convert, $this->version))
            ->setInput($this->baseFile . ' ' . $this->changeFile)
            ->setOutput(escapeshellarg($this->outputFile))
            ->build();
    }

    /**
     * Execute the command
     *
     * @param bool $reset Reset the options after execution
     *
     * @return string Path of the output image
     *
     * @see ImageMagick::execute()
     */
    public function execute(bool $reset = true): string
    {
        parent::execute($reset);
        return $this->outputFile;
    }

    /**
     * Validate an input image and return its escaped, resolved path
     *
     * @throws InvalidArgumentException If the path contains a null byte or the file doesn't exist
     */
    private function inputFile(string $filePath): string
    {
        if (str_contains($filePath, "\0")) {
            throw new InvalidArgumentException('Path contains null bytes');
        }
        if (! is_file($filePath)) {
            throw new InvalidArgumentException('The input file (' . $filePath . ') could not be located.');
        }

        return escapeshellarg(PathValidator::validatePath($filePath));
    }
}
