<?php

declare(strict_types=1);

namespace App;

final class Config
{
    public function __construct(
        public readonly string $botToken,
        public readonly ?string $webhookUrl,
        public readonly ?string $webhookSecret,
        public readonly string $logLevel,
        public readonly string $logPath,
    ) {
    }

    /**
     * @param array<string, mixed> $env usually $_ENV after Dotenv has loaded .env
     */
    public static function fromEnv(array $env, string $rootDir): self
    {
        $get = static function (string $key) use ($env): ?string {
            $value = $env[$key] ?? getenv($key);

            return is_string($value) && trim($value) !== '' ? trim($value) : null;
        };

        $token = $get('BOT_TOKEN') ?? throw new \RuntimeException('BOT_TOKEN is not set. Copy .env.example to .env and put your token there.');

        if (!preg_match('/^\d+:[\w-]{30,}$/', $token)) {
            throw new \RuntimeException("BOT_TOKEN doesn't look like a token from @BotFather");
        }

        $secret = $get('WEBHOOK_SECRET');
        if ($secret !== null && !preg_match('/^[A-Za-z0-9_-]{1,256}$/', $secret)) {
            throw new \RuntimeException('WEBHOOK_SECRET may only contain A-Z, a-z, 0-9, _ and -');
        }

        return new self(
            botToken: $token,
            webhookUrl: $get('WEBHOOK_URL'),
            webhookSecret: $secret,
            logLevel: $get('LOG_LEVEL') ?? 'info',
            logPath: $get('LOG_PATH') ?? $rootDir . '/logs/bot.log',
        );
    }
}
