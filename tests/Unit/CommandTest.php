<?php

declare(strict_types=1);

namespace Karla\Tests\Unit;

use Karla\Command;
use Karla\Option;
use Karla\Placement;
use Karla\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(Command::class)]
#[CoversClass(Option::class)]
final class CommandTest extends TestCase
{
    #[Test]
    public function anOptionIsItsFlagFollowedByItsValues(): void
    {
        $option = new Option(Placement::AfterInput, '-crop', '10x10+0+0');

        self::assertSame(['-crop', '10x10+0+0'], $option->arguments());
        self::assertSame(Placement::AfterInput, $option->placement);
    }

    #[Test]
    public function showsTheCommandAsAShellWould(): void
    {
        $command = new Command(['/usr/bin/magick', 'in put.jpg', '-resize', '100x100>', "it's.png"]);

        self::assertSame("/usr/bin/magick 'in put.jpg' -resize '100x100>' 'it'\\''s.png'", (string) $command);
    }
}
