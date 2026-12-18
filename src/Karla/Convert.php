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

/**
 * An edit of one image. Every method returns a new Convert, so an edit can be reused and nothing runs until save().
 *
 * Settings such as gravity() or background() apply to the operations after them, as in ImageMagick:
 * <code>
 * $karla->convert('photo.jpg')
 *     ->resize(800, 800, ResizeMode::Fill)
 *     ->gravity(Gravity::Center)
 *     ->crop(800, 800)
 *     ->save('square.jpg');
 * </code>
 */
final class Convert
{
    /** @var list<Option> */
    private array $options = [];

    /**
     * @internal Use Karla::convert()
     */
    public function __construct(private readonly Karla $karla, private readonly string $input)
    {
    }

    /**
     * Resize the image.
     *
     * @param ?int $width Width in pixels, or null to follow the height
     * @param ?int $height Height in pixels, or null to follow the width
     * @param bool $enlarge Also make images bigger that are smaller than the size
     */
    public function resize(
        ?int $width,
        ?int $height = null,
        ResizeMode $mode = ResizeMode::Fit,
        bool $enlarge = false
    ): self {
        if ($width === null && $height === null) {
            throw new InvalidArgumentException('Resize needs a width, a height or both');
        }
        self::requirePositive($width ?? 1, $height ?? 1);
        $geometry = ($width ?? '') . ($height === null ? '' : 'x' . $height)
            . match ($mode) {
                ResizeMode::Fit => '',
                ResizeMode::Fill => '^',
                ResizeMode::Stretch => '!',
            }
            . ($enlarge ? '' : '>');

        return $this->with('-resize', $geometry);
    }

    /**
     * Cut out an area. The offset is measured from the gravity, the top left corner by default.
     */
    public function crop(int $width, int $height, int $x = 0, int $y = 0): self
    {
        self::requirePositive($width, $height);
        $geometry = sprintf('%dx%d%+d%+d', $width, $height, $x, $y);

        // +repage drops the original canvas, so the result starts at 0,0
        return $this->with('-crop', $geometry)->with('+repage');
    }

    /**
     * Rotate clockwise; negative degrees rotate anticlockwise.
     *
     * @param ?string $background Colour for the uncovered corners, such as 'white' or '#ff0000'
     */
    public function rotate(float $degrees, ?string $background = null): self
    {
        $edit = $background === null ? $this : $this->background($background);

        return $edit->with('-rotate', self::number($degrees));
    }

    /** Mirror vertically (upside down) */
    public function flip(): self
    {
        return $this->with('-flip');
    }

    /** Mirror horizontally */
    public function flop(): self
    {
        return $this->with('-flop');
    }

    /** Merge all layers into one image */
    public function flatten(): self
    {
        return $this->with('-flatten');
    }

    /** Remove profiles and comments, such as EXIF data */
    public function strip(): self
    {
        return $this->with('-strip');
    }

    /**
     * Background colour for the operations after it, such as rotate() and polaroid()
     */
    public function background(string $color): self
    {
        return $this->with('-background', $color);
    }

    /**
     * Border colour for the operations after it, such as polaroid()
     */
    public function borderColor(string $color): self
    {
        return $this->with('-bordercolor', $color);
    }

    /**
     * Where the operations after it, such as crop(), place their geometry
     */
    public function gravity(Gravity $gravity): self
    {
        return $this->with('-gravity', $gravity->value);
    }

    /**
     * Compression quality of the output, from 1 (smallest file) to 100 (best quality)
     */
    public function quality(int $quality): self
    {
        if ($quality < 1 || $quality > 100) {
            throw new InvalidArgumentException('Quality must be between 1 and 100, got ' . $quality);
        }

        return $this->with('-quality', (string) $quality);
    }

    /**
     * Tint the image like an old photo.
     *
     * @param int $threshold From 0 to 100; around 80 is a good start
     */
    public function sepia(int $threshold = 80): self
    {
        if ($threshold < 0 || $threshold > 100) {
            throw new InvalidArgumentException('Sepia threshold must be between 0 and 100, got ' . $threshold);
        }

        return $this->with('-sepia-tone', $threshold . '%');
    }

    /**
     * Frame the image as an instant photo, tilted by the angle. Set the frame colour with borderColor() and the
     * shadow colour with background() first.
     */
    public function polaroid(float $angle = 0): self
    {
        if ($angle < -360 || $angle > 360) {
            throw new InvalidArgumentException('Polaroid angle must be between -360 and 360, got ' . $angle);
        }

        return $this->with('-polaroid', self::number($angle));
    }

    public function type(ImageType $type): self
    {
        return $this->with('-type', $type->value);
    }

    /**
     * Convert to a colorspace, such as 'sRGB', 'Gray' or 'CMYK'.
     *
     * @throws InvalidArgumentException If the installed ImageMagick doesn't know the colorspace
     */
    public function colorspace(string $colorspace): self
    {
        $this->requireListed(Listing::Colorspace, $colorspace);

        return $this->with('-colorspace', $colorspace);
    }

    /**
     * Combine or optimise layers, such as 'merge', 'flatten' or 'optimize'.
     *
     * @throws InvalidArgumentException If the installed ImageMagick doesn't know the method
     */
    public function layers(string $method): self
    {
        $this->requireListed(Listing::Layers, $method);

        return $this->with('-layers', $method);
    }

    /**
     * Resolution stored in the output, in pixels per inch. It doesn't change the pixels; resample() does.
     */
    public function density(float $x, ?float $y = null): self
    {
        return $this->with('-density', self::resolution($x, $y));
    }

    /**
     * Resolution to read the input at, such as 300 for a PDF or SVG. Without it they are read at 72 pixels per inch.
     */
    public function readDensity(float $x, ?float $y = null): self
    {
        return $this->withBeforeInput('-density', self::resolution($x, $y));
    }

    /**
     * Size of the input in pixels, for formats that don't store it, such as raw RGB data.
     */
    public function readSize(int $width, int $height): self
    {
        self::requirePositive($width, $height);

        return $this->withBeforeInput('-size', $width . 'x' . $height);
    }

    /**
     * Change the resolution and scale the pixels to keep the physical size.
     */
    public function resample(float $x, ?float $y = null): self
    {
        return $this->with('-resample', self::resolution($x, $y));
    }

    /**
     * Apply a colour profile; applying a second one converts from the first to the second.
     *
     * @throws InvalidArgumentException If the profile file doesn't exist
     */
    public function addProfile(string $path): self
    {
        return $this->with('-profile', Files::input($path));
    }

    /**
     * Remove a profile, such as 'icc', 'exif' or 'iptc', or '*' for all of them.
     */
    public function removeProfile(string $name): self
    {
        return $this->with('+profile', $name);
    }

    /**
     * Add options Karla doesn't wrap, one argument per string: raw('-vignette', '5x65000', '-blur', '0x2').
     * They go after the input, in order with the other options.
     */
    public function raw(string $flag, string ...$values): self
    {
        return $this->with($flag, ...$values);
    }

    /**
     * The command save() would run.
     *
     * @param ?string $format Write this format, such as 'png', instead of choosing it from the file extension
     */
    public function command(string $output, ?string $format = null): Command
    {
        return $this->karla->command(
            Tool::Convert,
            [$this->input],
            $this->options,
            [Files::withFormat(Files::output($output), $format)]
        );
    }

    /**
     * Run the edit and write the result.
     *
     * @param ?string $format Write this format, such as 'png', instead of choosing it from the file extension
     *
     * @return string The output path
     *
     * @throws InvalidArgumentException If the output folder doesn't exist or isn't writable
     * @throws ProcessFailedException If ImageMagick fails
     */
    public function save(string $output, ?string $format = null): string
    {
        $this->karla->run($this->command($output, $format));

        return $output;
    }

    private function with(string $flag, string ...$values): self
    {
        $copy = clone $this;
        $copy->options[] = new Option(Placement::AfterInput, $flag, ...$values);

        return $copy;
    }

    private function withBeforeInput(string $flag, string ...$values): self
    {
        $copy = clone $this;
        $copy->options[] = new Option(Placement::BeforeInput, $flag, ...$values);

        return $copy;
    }

    private function requireListed(Listing $listing, string $name): void
    {
        if (! $this->karla->supports($listing, $name)) {
            throw new InvalidArgumentException(sprintf('ImageMagick has no %s named %s', $listing->value, $name));
        }
    }

    private static function requirePositive(int $width, int $height): void
    {
        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException(sprintf('Sizes must be positive, got %dx%d', $width, $height));
        }
    }

    private static function resolution(float $x, ?float $y): string
    {
        if ($x <= 0 || ($y !== null && $y <= 0)) {
            throw new InvalidArgumentException('Resolutions must be positive');
        }

        return self::number($x) . 'x' . self::number($y ?? $x);
    }

    /** A float without a trailing .0, as ImageMagick shows numbers */
    private static function number(float $number): string
    {
        return rtrim(rtrim(sprintf('%.4F', $number), '0'), '.');
    }
}
