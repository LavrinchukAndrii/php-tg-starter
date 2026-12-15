<?php

declare(strict_types=1);

namespace App\Tests;

use App\CommandParser;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CommandParserTest extends TestCase
{
    #[TestWith(['/start', 'start', ''])]
    #[TestWith(['/echo hello world', 'echo', 'hello world'])]
    #[TestWith(['  /echo   spaced   out  ', 'echo', 'spaced   out'])]
    #[TestWith(['/ECHO Hi', 'echo', 'Hi'])]
    #[TestWith(['/echo@starter_test_bot hi', 'echo', 'hi'])]
    #[TestWith(['/echo@Starter_Test_Bot hi', 'echo', 'hi'])]
    #[TestWith(["/echo line one\nline two", 'echo', "line one\nline two"])]
    #[TestWith(['/echo привіт', 'echo', 'привіт'])]
    public function testParses(string $text, string $command, string $args): void
    {
        self::assertSame([$command, $args], CommandParser::parse($text, 'starter_test_bot'));
    }

    #[TestWith(['hello'])]
    #[TestWith([''])]
    #[TestWith(['/'])]
    #[TestWith(['not /start'])]
    #[TestWith(['/echo@other_bot hi'])]
    #[TestWith(['/команда'])]
    public function testIgnores(string $text): void
    {
        self::assertNull(CommandParser::parse($text, 'starter_test_bot'));
    }

    public function testMentionIsAcceptedWhenOwnUsernameIsUnknown(): void
    {
        self::assertSame(['help', ''], CommandParser::parse('/help@whatever_bot'));
    }
}
