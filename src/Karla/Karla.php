<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2026-12-18
 */

declare(strict_types=1);

namespace Karla;

use Karla\Exception\InvalidArgumentException;
use Karla\Exception\ProcessFailedException;
use Karla\Exception\RuntimeException;
use Karla\Process\NativeProcessRunner;
use Karla\Process\ProcessResult;
use Karla\Process\ProcessRunner;

/**
 * An ImageMagick installation, and the entry point to working with images.
 *
 * <code>
 * $karla = Karla::detect();
 * $karla->convert('photo.jpg')->resize(800, 600)->quality(85)->save('photo-small.jpg');
 * $info = $karla->identify('photo.jpg');
 * </code>
 */
final class Karla
{
    /** identify -format string for ImageInfo: width, height, format, depth, colorspace, resolution and its unit */
    private const INFO_FORMAT = '%w|%h|%m|%z|%[colorspace]|%x|%y|%U';

    private readonly Version $version;

    /** @var array<string, string> Resource name => limit */
    private array $limits = [];

    /** @var array<string, list<string>> Listing => lower-case names, filled on first use */
    private array $lists = [];

    /**
     * @param string $binPath Folder with the ImageMagick binaries
     * @param ?Version $version The ImageMagick version in that folder, or null to detect it
     *
     * @throws InvalidArgumentException If the folder doesn't exist or has no ImageMagick
     */
    public function __construct(
        private readonly string $binPath,
        ?Version $version = null,
        private readonly ProcessRunner $runner = new NativeProcessRunner()
    ) {
        if (str_contains($binPath, "\0") || ! is_dir($binPath)) {
            throw new InvalidArgumentException('The ImageMagick folder (' . $binPath . ') does not exist');
        }
        $this->version = $version ?? $this->detectVersion();
    }

    /**
     * Use the first ImageMagick found on PATH.
     *
     * @throws InvalidArgumentException If there is none
     */
    public static function detect(ProcessRunner $runner = new NativeProcessRunner()): self
    {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $folder) {
            if ($folder === '' || ! is_dir($folder)) {
                continue;
            }
            try {
                return new self($folder, null, $runner);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        throw new InvalidArgumentException('ImageMagick was not found on PATH');
    }

    public function version(): Version
    {
        return $this->version;
    }

    /**
     * A copy that limits a resource for every command, such as withLimit(Resource::Memory, '256MiB') or
     * withLimit(Resource::Time, '30') for 30 seconds. Worth setting for images from untrusted sources.
     */
    public function withLimit(Resource $resource, string $limit): self
    {
        if (preg_match('/^[0-9]+(\.[0-9]+)?\s*[a-z]*$/i', $limit) !== 1) {
            throw new InvalidArgumentException('Invalid limit: ' . $limit);
        }
        $copy = clone $this;
        $copy->limits[$resource->value] = $limit;

        return $copy;
    }

    /**
     * Start editing an image.
     *
     * @param string $input Path of an existing image
     * @param ?string $format Read the input as this format, such as 'jpeg', instead of letting ImageMagick detect it
     *                        from the content. Recommended for images from untrusted sources.
     *
     * @throws InvalidArgumentException If the image doesn't exist
     */
    public function convert(string $input, ?string $format = null): Convert
    {
        return new Convert($this, Files::withFormat(Files::input($input), $format));
    }

    /**
     * Start placing one image on top of another.
     *
     * @param string $base Path of the image underneath
     * @param string $overlay Path of the image on top
     *
     * @throws InvalidArgumentException If an image doesn't exist
     */
    public function composite(string $base, string $overlay): Composite
    {
        return new Composite($this, Files::input($base), Files::input($overlay));
    }

    /**
     * Read an image's properties.
     *
     * @param ?string $format Read the image as this format, see convert()
     *
     * @throws InvalidArgumentException If the image doesn't exist
     * @throws ProcessFailedException If ImageMagick can't read it
     */
    public function identify(string $file, ?string $format = null): ImageInfo
    {
        $path = Files::input($file);
        $command = $this->command(
            Tool::Identify,
            [Files::withFormat($path, $format) . '[0]'],
            [
                new Option(Placement::BeforeInput, '-ping'),
                new Option(Placement::BeforeInput, '-format', self::INFO_FORMAT),
            ]
        );
        $fields = explode('|', trim($this->run($command)->output));
        if (count($fields) !== 8) {
            throw new RuntimeException('Unexpected identify output for ' . $path);
        }
        [$width, $height, $format, $depth, $colorspace, $x, $y, $unit] = $fields;
        $unit = ResolutionUnit::tryFrom($unit);

        return new ImageInfo(
            $path,
            (int) $width,
            (int) $height,
            $format,
            (int) $depth,
            $colorspace,
            $unit === null ? null : new Resolution((float) $x, (float) $y, $unit)
        );
    }

    /**
     * Whether this installation knows a name in one of its lists, ignoring case. The list is read once per instance.
     */
    public function supports(Listing $listing, string $name): bool
    {
        $this->lists[$listing->value] ??= $this->readList($listing);

        return in_array(strtolower(trim($name)), $this->lists[$listing->value], true);
    }

    /**
     * Run an ImageMagick tool with arguments Karla doesn't wrap, such as raw(Tool::Identify, '-list', 'font').
     *
     * @throws ProcessFailedException If ImageMagick fails
     */
    public function raw(Tool $tool, string ...$arguments): ProcessResult
    {
        return $this->run($this->command($tool, [], [new Option(Placement::AfterInput, ...array_values($arguments))]));
    }

    /**
     * Run a command.
     *
     * @throws ProcessFailedException If ImageMagick fails
     */
    public function run(Command $command): ProcessResult
    {
        $result = $this->runner->run($command);
        if (! $result->isSuccess()) {
            throw new ProcessFailedException($command, $result);
        }

        return $result;
    }

    /**
     * Build a command: tool, limits, read settings, inputs, the other options in order, then the output arguments.
     *
     * @internal Used by Convert and Composite
     *
     * @param list<string> $inputs
     * @param list<Option> $options
     * @param list<string> $outputArguments
     */
    public function command(Tool $tool, array $inputs, array $options, array $outputArguments = []): Command
    {
        $arguments = $this->version->tool($this->binPath, $tool);
        foreach ($this->limits as $resource => $limit) {
            array_push($arguments, '-limit', $resource, $limit);
        }
        foreach ($options as $option) {
            if ($option->placement === Placement::BeforeInput) {
                array_push($arguments, ...$option->arguments());
            }
        }
        array_push($arguments, ...$inputs);
        foreach ($options as $option) {
            if ($option->placement === Placement::AfterInput) {
                array_push($arguments, ...$option->arguments());
            }
        }
        array_push($arguments, ...$outputArguments);

        return new Command($arguments, $this->environment());
    }

    /**
     * PHP's environment with the bin path first on PATH, so ImageMagick finds helpers such as Ghostscript next to it.
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        $environment = getenv();
        $key = 'PATH';
        foreach (array_keys($environment) as $name) {
            // Windows names it Path
            if (strcasecmp($name, 'PATH') === 0) {
                $key = $name;
                break;
            }
        }
        $environment[$key] = rtrim($this->binPath, '/\\') . PATH_SEPARATOR . ($environment[$key] ?? '');

        return $environment;
    }

    private function detectVersion(): Version
    {
        // magick is ImageMagick 7; convert is ImageMagick 6. Skip binaries that aren't ImageMagick, such as Windows'
        // own convert.exe.
        foreach (['magick' => Version::Seven, 'convert' => Version::Six] as $name => $default) {
            $binary = Version::binary($this->binPath, $name);
            if (! is_file($binary)) {
                continue;
            }
            $output = $this->runner->run(new Command([$binary, '-version']))->output;
            if (preg_match('/ImageMagick (\d+)/', $output, $matches) === 1) {
                return Version::tryFrom((int) $matches[1]) ?? $default;
            }
        }

        throw new InvalidArgumentException('ImageMagick was not found in ' . $this->binPath);
    }

    /**
     * @return list<string>
     */
    private function readList(Listing $listing): array
    {
        $output = $this->raw(Tool::Convert, '-list', $listing->value)->output;
        $names = [];
        foreach (explode("\n", $output) as $line) {
            // Entries start the line; formats are marked with * when they have a native blob support
            $name = rtrim(strtok(trim($line), " \t") ?: '', '*');
            if ($name !== '') {
                $names[] = strtolower($name);
            }
        }

        return $names;
    }
}
