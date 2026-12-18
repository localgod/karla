<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Exception\InvalidArgumentException;
use Karla\Files;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Files::class)]
final class FilesTest extends TestCase
{
    #[Test]
    public function resolvesAnInputFileToItsAbsolutePath(): void
    {
        $path = dirname(self::fixture('demo.jpg')) . '/../fixtures/demo.jpg';

        self::assertSame(self::fixture('demo.jpg'), Files::input($path));
    }

    #[Test]
    public function acceptsAReadOnlyInputFile(): void
    {
        $input = $this->tempDir() . '/read-only.jpg';
        copy(self::fixture('demo.jpg'), $input);
        chmod($input, 0444);

        self::assertSame(realpath($input), Files::input($input));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'missing file' => ['/no/such/image.jpg'];
        yield 'folder' => [__DIR__];
        yield 'null byte' => ["/tmp/image.jpg\0.png"];
    }

    #[Test]
    #[DataProvider('invalidInputs')]
    public function rejectsInvalidInputFiles(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);

        Files::input($path);
    }

    #[Test]
    public function acceptsAnOutputFileInAWritableFolder(): void
    {
        $output = $this->tempDir() . '/out.png';

        self::assertSame($output, Files::output($output));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidOutputs(): iterable
    {
        yield 'null byte in the folder' => ["/out\0dir/out.png", 'null bytes'];
        yield 'null byte in the name' => ["/out.png\0.sh", 'null bytes'];
        yield 'missing folder' => ['/missing/out.png', 'does not exist'];
    }

    #[Test]
    #[DataProvider('invalidOutputs')]
    public function rejectsInvalidOutputFiles(string $path, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        Files::output($this->tempDir() . $path);
    }

    #[Test]
    public function rejectsAReadOnlyOutputFolder(): void
    {
        $folder = $this->tempDir() . '/read-only';
        mkdir($folder);
        chmod($folder, 0555);
        if (is_writable($folder)) {
            self::markTestSkipped('Permissions are not enforced here (Windows or running as root).');
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('is not writable');

        Files::output($folder . '/out.png');
    }

    #[Test]
    public function prefixesAFormat(): void
    {
        self::assertSame('jpeg:/tmp/in.jpg', Files::withFormat('/tmp/in.jpg', 'jpeg'));
        self::assertSame('/tmp/in.jpg', Files::withFormat('/tmp/in.jpg', null));
    }

    #[Test]
    public function rejectsAFormatThatIsNotAName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Files::withFormat('/tmp/in.jpg', 'msl:../x');
    }
}
