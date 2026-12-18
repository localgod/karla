<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Command;
use Karla\Composite;
use Karla\Exception\InvalidArgumentException;
use Karla\Files;
use Karla\Gravity;
use Karla\Karla;
use Karla\Option;
use Karla\Tests\Support\FakeProcessRunner;
use Karla\Tests\TestCase;
use Karla\Tool;
use Karla\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Composite::class)]
#[CoversClass(Karla::class)]
#[CoversClass(Option::class)]
#[CoversClass(Command::class)]
#[CoversClass(Files::class)]
final class CompositeTest extends TestCase
{
    /**
     * @return iterable<string, array{Version}>
     */
    public static function versions(): iterable
    {
        yield 'ImageMagick 6' => [Version::Six];
        yield 'ImageMagick 7' => [Version::Seven];
    }

    #[Test]
    #[DataProvider('versions')]
    public function composesTheOverlayOnTheBaseWithConvert(Version $version): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::composite($version)
            ->gravity(Gravity::SouthEast)
            ->offset(10, -5)
            ->dissolve(60)
            ->command($output);

        self::assertArguments($version, Tool::Convert, [
            self::fixture('demo.jpg'),
            self::fixture('sRGB_Color_Space_Profile.icm'),
            '-gravity', 'SouthEast',
            '-geometry', '+10-5',
            '-compose', 'dissolve',
            '-define', 'compose:args=60',
            '-composite',
            $output,
        ], $command);
    }

    #[Test]
    public function addsRawSettingsForTheCompositeOperator(): void
    {
        $output = $this->tempDir() . '/out.png';

        $command = self::composite(Version::Seven)->raw('-compose', 'multiply')->command($output, 'png');

        $expected = ['-compose', 'multiply', '-composite', 'png:' . $output];
        self::assertSame($expected, array_slice($command->arguments, -4));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidPercentages(): iterable
    {
        yield 'below 0' => [-1];
        yield 'above 100' => [101];
    }

    #[Test]
    #[DataProvider('invalidPercentages')]
    public function rejectsADissolveOutside0To100(int $percent): void
    {
        $this->expectException(InvalidArgumentException::class);

        self::composite(Version::Seven)->dissolve($percent);
    }

    #[Test]
    public function returnsANewCompositeForEveryChange(): void
    {
        $output = $this->tempDir() . '/out.png';
        $composite = self::composite(Version::Seven);

        $composite->dissolve(50);

        self::assertNotContains('-compose', $composite->command($output)->arguments);
    }

    #[Test]
    public function savesAndReturnsTheOutputPath(): void
    {
        $runner = new FakeProcessRunner();
        $output = $this->tempDir() . '/out.png';

        $saved = self::karlaFor(Version::Seven, $runner)
            ->composite(self::fixture('demo.jpg'), self::fixture('demo.jpg'))
            ->save($output);

        self::assertSame($output, $saved);
        $arguments = $runner->lastCommand()->arguments;
        self::assertSame($output, end($arguments));
    }

    /**
     * Any two existing files do for building commands; the profile stands in for an overlay image.
     */
    private static function composite(Version $version): Composite
    {
        return self::karlaFor($version)
            ->composite(self::fixture('demo.jpg'), self::fixture('sRGB_Color_Space_Profile.icm'));
    }
}
