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
 * Places an overlay on top of a base image. Every method returns a new Composite; nothing runs until save().
 *
 * <code>
 * $karla->composite('photo.jpg', 'logo.png')
 *     ->gravity(Gravity::SouthEast)
 *     ->offset(10, 10)
 *     ->dissolve(60)
 *     ->save('photo-with-logo.jpg');
 * </code>
 *
 * It runs convert's -composite operator. ImageMagick's separate composite tool swaps its images since 7.1.2-37
 * (ImageMagick issue #9212).
 */
final class Composite
{
    /** @var list<Option> */
    private array $options = [];

    /**
     * @internal Use Karla::composite()
     */
    public function __construct(
        private readonly Karla $karla,
        private readonly string $base,
        private readonly string $overlay
    ) {
    }

    /**
     * Where to place the overlay; the top left corner by default
     */
    public function gravity(Gravity $gravity): self
    {
        return $this->with('-gravity', $gravity->value);
    }

    /**
     * Move the overlay away from its gravity, such as offset(10, 10) for 10 pixels in from a corner
     */
    public function offset(int $x, int $y): self
    {
        return $this->with('-geometry', sprintf('%+d%+d', $x, $y));
    }

    /**
     * Blend the overlay in: 0 is invisible, 100 is opaque
     */
    public function dissolve(int $percent): self
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Dissolve must be between 0 and 100, got ' . $percent);
        }

        return $this->with('-compose', 'dissolve')->with('-define', 'compose:args=' . $percent);
    }

    /**
     * Add settings Karla doesn't wrap for the -composite operator, such as raw('-compose', 'multiply').
     */
    public function raw(string $flag, string ...$values): self
    {
        return $this->with($flag, ...$values);
    }

    /**
     * The command save() would run.
     */
    public function command(string $output, ?string $format = null): Command
    {
        return $this->karla->command(
            Tool::Convert,
            [$this->base, $this->overlay],
            $this->options,
            ['-composite', Files::withFormat(Files::output($output), $format)]
        );
    }

    /**
     * Combine the images and write the result.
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
}
