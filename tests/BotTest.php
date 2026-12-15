<?php

declare(strict_types=1);

namespace App\Tests;

use App\App;
use App\Bot;
use App\Commands\Command;
use App\Context;
use App\Tests\Support\FakeTelegramApi;
use App\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class BotTest extends TestCase
{
    private FakeTelegramApi $api;

    private Bot $bot;

    protected function setUp(): void
    {
        $this->api = new FakeTelegramApi();
        $this->bot = App::bot($this->api, new NullLogger(), 'starter_test_bot');
    }

    public function testStartGreetsInUkrainianWhenUserIsUkrainian(): void
    {
        $this->bot->handle(Fixtures::update('private_start'));

        $sent = $this->api->lastSent();
        self::assertSame(111222333, $sent['chat_id']);
        self::assertStringContainsString('Привіт, <b>Олена Коваль</b>', $sent['text']);
        self::assertSame('HTML', $sent['options']['parse_mode']);
    }

    public function testStartFallsBackToEnglish(): void
    {
        $this->bot->handle(Fixtures::text('/start'));

        self::assertStringStartsWith('Hi, <b>Test</b>', $this->api->lastSent()['text']);
    }

    public function testHelpListsEveryCommand(): void
    {
        $this->bot->addCommand(new class implements Command {
            public function name(): string { return 'weather'; }
            public function description(): string { return 'Weather <now>'; }
            public function handle(Context $ctx): void {}
        });

        $this->bot->handle(Fixtures::text('/help'));

        $text = $this->api->lastSent()['text'];
        foreach (['/start', '/help', '/echo', '/weather'] as $command) {
            self::assertStringContainsString($command, $text);
        }
        self::assertStringContainsString('Weather &lt;now&gt;', $text, 'descriptions must be escaped for HTML mode');
    }

    public function testEchoInGroupRepliesToTheMessageAndKeepsTextAsIs(): void
    {
        $this->bot->handle(Fixtures::update('group_echo'));

        $sent = $this->api->lastSent();
        self::assertSame(-1001234567890, $sent['chat_id']);
        self::assertSame('Hello <b>world</b>', $sent['text']);
        self::assertArrayNotHasKey('parse_mode', $sent['options']);
        self::assertSame(230, $sent['options']['reply_parameters']['message_id']);
    }

    public function testEchoWithoutTextShowsUsage(): void
    {
        $this->bot->handle(Fixtures::text('/echo'));

        self::assertSame('Usage: /echo <text>', $this->api->lastSent()['text']);
    }

    public function testCaptionIsTreatedAsText(): void
    {
        $this->bot->handle(Fixtures::update('photo_with_caption'));

        self::assertSame('caption works too', $this->api->lastSent()['text']);
    }

    public function testUnknownCommandInPrivateChat(): void
    {
        $this->bot->handle(Fixtures::text('/unknown'));

        self::assertSame("I don't know /unknown. Try /help", $this->api->lastSent()['text']);
    }

    public function testStaysQuietInGroupsUnlessAddressed(): void
    {
        $this->bot->handle(Fixtures::text('/unknown', 'group'));
        $this->bot->handle(Fixtures::text('just chatting', 'group'));
        $this->bot->handle(Fixtures::text('/help@other_bot', 'group'));

        self::assertSame([], $this->api->sent);
    }

    public function testPlainTextInPrivateChatGetsAHint(): void
    {
        $this->bot->handle(Fixtures::text('hello?'));

        self::assertStringContainsString('/help', $this->api->lastSent()['text']);
    }

    public function testIgnoresUpdatesWithoutMessages(): void
    {
        $this->bot->handle(Fixtures::update('callback_query'));

        self::assertSame([], $this->api->sent);
    }

    public function testRejectsInvalidCommandNames(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->bot->addCommand(new class implements Command {
            public function name(): string { return 'Bad-Name'; }
            public function description(): string { return ''; }
            public function handle(Context $ctx): void {}
        });
    }
}
