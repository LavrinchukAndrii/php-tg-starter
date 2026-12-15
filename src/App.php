<?php

declare(strict_types=1);

namespace App;

use App\Commands\EchoCommand;
use App\Commands\HelpCommand;
use App\Commands\StartCommand;
use App\Http\WebhookHandler;
use App\Telegram\HttpTelegramApi;
use App\Telegram\TelegramApi;
use Dotenv\Dotenv;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

/**
 * Wires everything together. No DI container: for a bot this size
 * a few `new` calls are easier to follow.
 */
final class App
{
    private function __construct(
        public readonly Config $config,
        public readonly LoggerInterface $logger,
        public readonly TelegramApi $api,
        public readonly Bot $bot,
    ) {
    }

    public static function boot(string $rootDir): self
    {
        if (is_file($rootDir . '/.env')) {
            Dotenv::createImmutable($rootDir)->safeLoad();
        }

        $config = Config::fromEnv($_ENV, $rootDir);
        $logger = self::logger($config);
        $api = new HttpTelegramApi($config->botToken, logger: $logger);

        return new self($config, $logger, $api, self::bot($api, $logger));
    }

    /**
     * Register your commands here.
     */
    public static function bot(TelegramApi $api, LoggerInterface $logger, ?string $username = null): Bot
    {
        $bot = new Bot($api, $logger, $username);

        return $bot
            ->addCommand(new StartCommand())
            ->addCommand(new HelpCommand(static fn (): array => $bot->commands()))
            ->addCommand(new EchoCommand());
    }

    public function webhook(): WebhookHandler
    {
        return new WebhookHandler($this->bot, $this->logger, $this->config->webhookSecret);
    }

    private static function logger(Config $config): LoggerInterface
    {
        $level = match (strtolower($config->logLevel)) {
            'debug' => Level::Debug,
            'warning' => Level::Warning,
            'error' => Level::Error,
            default => Level::Info,
        };
        $format = new LineFormatter("[%datetime%] %level_name%: %message% %context%\n", 'Y-m-d H:i:s', true, true);

        $logger = new Logger('bot');
        $logger->pushHandler((new StreamHandler($config->logPath, $level))->setFormatter($format));

        // In Docker you want logs in `docker compose logs` too.
        if (PHP_SAPI === 'cli' || getenv('LOG_TO_STDERR') === '1') {
            $logger->pushHandler((new StreamHandler('php://stderr', $level))->setFormatter($format));
        }

        return $logger;
    }
}
