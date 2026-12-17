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
 * @since    2026-03-26
 */

declare(strict_types=1);

namespace Karla;

/**
 * Centralises ImageMagick command construction.
 *
 * Each Program subclass (Convert, Identify, …) delegates to this class from
 * its getCommand() method, keeping quoting/escaping logic and the IM6-vs-IM7
 * binary-selection logic in a single, easily testable place.
 *
 * @category Utility
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 */
class CommandBuilder
{
    /**
     * Settings that change how ImageMagick reads the input file, so they must
     * precede it (e.g. the resolution a PDF is rasterised at).
     *
     * @var list<string>
     */
    private const READ_SETTINGS = ['-density', '-size'];

    /**
     * Settings used by later operators (e.g. the colour -rotate fills corners with).
     *
     * @var list<string>
     */
    private const IMAGE_SETTINGS = ['-background', '-bordercolor', '-gravity', '-quality'];

    /**
     * Escaped input file path
     *
     * @var string
     */
    private string $inputFile = '';

    /**
     * Escaped output file path
     *
     * @var string
     */
    private string $outputFile = '';

    /**
     * @param Query       $query     The current query (holds accumulated options)
     * @param string      $binPath   Path prefix for binaries (may include PATH export)
     * @param string      $binary    Platform-appropriate binary name (e.g. "convert")
     * @param int|null    $imVersion Detected ImageMagick major version (6 or 7)
     */
    public function __construct(
        private Query $query,
        private string $binPath,
        private string $binary,
        private ?int $imVersion
    ) {
    }

    /**
     * Set the (already-escaped) input file path.
     *
     * The caller is responsible for escaping the path with escapeshellarg()
     * before passing it here; this method stores the value as-is so that
     * escaping is never applied twice.
     *
     * @param string $escapedFilePath Shell-safe file path
     */
    public function setInput(string $escapedFilePath): self
    {
        $this->inputFile = $escapedFilePath;
        return $this;
    }

    /**
     * Set the (already-escaped) output file path.
     *
     * @param string $escapedFilePath Shell-safe file path
     */
    public function setOutput(string $escapedFilePath): self
    {
        $this->outputFile = $escapedFilePath;
        return $this;
    }

    /**
     * Assemble and return the complete command string.
     *
     * Parts are joined with a single space; empty optional parts (options or
     * files that were not set) are simply omitted, so no extra whitespace is
     * introduced.
     */
    public function build(): string
    {
        $parts = [$this->getBaseCommand()];

        $inputOptions = $this->query->getInputOptions();
        $outputOptions = $this->query->getOutputOptions();

        // ImageMagick 6's convert reads the input first and then applies all settings before any
        // operator, wherever they appear. ImageMagick 7's magick processes arguments in order and
        // fails with "no images found" on an operator before the input. Reproduce IM6 behaviour:
        // read settings, input, image settings, then operators.
        if ($this->isMagick7Convert()) {
            $readSettings = $this->filterOptions($inputOptions, self::READ_SETTINGS);
            $imageSettings = $this->filterOptions($inputOptions, self::IMAGE_SETTINGS);
            $operators = array_diff_key($inputOptions, $readSettings, $imageSettings);
            $inputOptions = $readSettings;
            $outputOptions = [...$imageSettings, ...$operators, ...$outputOptions];
        }

        $inOptions = $this->query->prepareOptions($inputOptions);
        if ($inOptions !== '') {
            $parts[] = $inOptions;
        }

        if ($this->inputFile !== '') {
            $parts[] = $this->inputFile;
        }

        $outOptions = $this->query->prepareOptions($outputOptions);
        if ($outOptions !== '') {
            $parts[] = $outOptions;
        }

        if ($this->outputFile !== '') {
            $parts[] = $this->outputFile;
        }

        return implode(' ', $parts);
    }

    /**
     * Return the options whose flag is one of the given flags, keeping their keys.
     *
     * @param array<string> $options
     * @param list<string>       $flags
     *
     * @return array<string>
     */
    private function filterOptions(array $options, array $flags): array
    {
        return array_filter(
            $options,
            fn (string $option): bool => in_array(strtok(trim($option), ' '), $flags, true)
        );
    }

    /**
     * Whether this is a convert command run through ImageMagick 7's `magick`.
     */
    private function isMagick7Convert(): bool
    {
        return $this->imVersion !== null && $this->imVersion >= 7
            && str_replace('.exe', '', $this->binary) === 'convert';
    }

    /**
     * Return the base binary invocation, handling ImageMagick 7 vs 6.
     *
     * ImageMagick 7 consolidates all tools under the unified `magick` command:
     * - `convert` becomes `magick`
     * - `identify` / `composite` become `magick identify` / `magick composite`
     *
     * ImageMagick 6 keeps the individual tool binaries as-is.
     */
    private function getBaseCommand(): string
    {
        if ($this->imVersion !== null && $this->imVersion >= 7) {
            // Strip the .exe suffix (if any) before comparing the command name
            $command = str_replace('.exe', '', $this->binary);
            $magickBin = Platform::getBinary('magick');

            if ($command === 'convert') {
                return Platform::getExecutable($this->binPath, $magickBin);
            }

            if (in_array($command, ['identify', 'composite'])) {
                return Platform::getExecutable($this->binPath, $magickBin) . ' ' . $command;
            }
        }

        return Platform::getExecutable($this->binPath, $this->binary);
    }
}
