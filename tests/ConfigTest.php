<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    private const TOKEN = '123456789:AAHfakeFAKEfakeFAKEfakeFAKEfake_12';

    public function testReadsEnv(): void
    {
        $config = Config::fromEnv([
            'BOT_TOKEN' => self::TOKEN,
            'WEBHOOK_URL' => 'https://bot.example.com/',
            'WEBHOOK_SECRET' => 'abc_DEF-123',
            'LOG_LEVEL' => 'debug',
        ], '/srv/bot');

        self::assertSame(self::TOKEN, $config->botToken);
        self::assertSame('https://bot.example.com/', $config->webhookUrl);
        self::assertSame('abc_DEF-123', $config->webhookSecret);
        self::assertSame('debug', $config->logLevel);
        self::assertSame('/srv/bot/logs/bot.log', $config->logPath);
    }

    public function testEmptyOptionalValuesBecomeNull(): void
    {
        $config = Config::fromEnv(['BOT_TOKEN' => self::TOKEN, 'WEBHOOK_URL' => '', 'WEBHOOK_SECRET' => '  '], '/srv');

        self::assertNull($config->webhookUrl);
        self::assertNull($config->webhookSecret);
        self::assertSame('info', $config->logLevel);
    }

    public function testMissingToken(): void
    {
        $this->expectExceptionMessage('BOT_TOKEN is not set');

        Config::fromEnv(['BOT_TOKEN' => ''], '/srv');
    }

    public function testObviouslyWrongToken(): void
    {
        $this->expectExceptionMessage("doesn't look like a token");

        Config::fromEnv(['BOT_TOKEN' => 'paste-token-here'], '/srv');
    }

    public function testSecretWithForbiddenCharacters(): void
    {
        $this->expectExceptionMessage('WEBHOOK_SECRET may only contain');

        Config::fromEnv(['BOT_TOKEN' => self::TOKEN, 'WEBHOOK_SECRET' => 'has spaces!'], '/srv');
    }
}
