# php-tg-starter

[![CI](https://github.com/LavrinchukAndrii/php-tg-starter/actions/workflows/ci.yml/badge.svg)](https://github.com/LavrinchukAndrii/php-tg-starter/actions/workflows/ci.yml)
[![Packagist Version](https://img.shields.io/packagist/v/lavrinchukandrii/php-tg-starter)](https://packagist.org/packages/lavrinchukandrii/php-tg-starter)
[![Downloads](https://img.shields.io/packagist/dt/lavrinchukandrii/php-tg-starter)](https://packagist.org/packages/lavrinchukandrii/php-tg-starter)
![PHP](https://img.shields.io/badge/php-8.2%20%7C%208.3%20%7C%208.4-777bb4)
![PHPStan](https://img.shields.io/badge/phpstan-level%208-brightgreen)
![Docker](https://img.shields.io/badge/docker-ready-2496ed)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

**English** · [Українська](README.uk.md)

A starter template for a Telegram bot in plain PHP. It has a webhook, a command router, long polling for local development, logging and Docker, with no framework and nothing you don't need.

Every time I started a new bot I ended up writing the same things again: checking the webhook secret, parsing `/command@botname args`, not crashing the whole bot on one bad update, a script to register the webhook... So I put them in one place. Clone it, add your token and start writing commands.

## What's inside

- **Webhook** endpoint (`public/index.php`) with secret token verification, so nobody can post fake updates to your URL.
- **Long polling** (`composer polling`) for local development, with no public URL, HTTPS or ngrok needed.
- **Command router** that understands `/cmd`, `/cmd args` and `/cmd@your_bot args`, and ignores commands meant for other bots in groups.
- **Three example commands:** `/start` (greets in Ukrainian or English depending on the user's language), `/help` (generated from registered commands) and `/echo`.
- **Failure handling.** A failing update is logged, and Telegram still gets `200`, so it doesn't re-send the same update forever and block every update behind it.
- **Logging** with Monolog to `logs/bot.log` and to stderr (so `docker compose logs` works).
- **Docker:** PHP 8.3 + Apache, a health check, and a separate `polling` service for development.
- **Webhook management:** `composer webhook:set|info|delete`. `set` also syncs the command menu in Telegram.
- Tests (PHPUnit), PHPStan level 8, and CI that also builds and smoke-tests the Docker image.

## Quick start (local, 2 minutes)

1. Create a bot with [@BotFather](https://t.me/BotFather) and copy the token.
2. Create the project and configure it:

   ```bash
   composer create-project lavrinchukandrii/php-tg-starter my-bot
   cd my-bot
   cp .env.example .env      # put BOT_TOKEN in .env
   ```

   Or clone it with `git clone https://github.com/LavrinchukAndrii/php-tg-starter.git my-bot` and run `composer install`.

3. Start polling:

   ```bash
   composer polling
   ```

   ```
   [2026-12-15 19:02:11] INFO: Polling as @my_test_bot. Ctrl+C to stop.
   [2026-12-15 19:02:15] INFO: Command {"command":"start","chat_id":111222333,"user_id":111222333}
   ```

4. Open your bot in Telegram and send `/start`.

## Deploying with a webhook

You need a server with HTTPS (Telegram won't call plain HTTP).

```bash
# .env
BOT_TOKEN=123456789:AA...
WEBHOOK_URL=https://bot.example.com/
WEBHOOK_SECRET=$(php -r 'echo bin2hex(random_bytes(24));')

docker compose up -d --build     # bot on port 8080, put nginx/Caddy with TLS in front
composer webhook:set             # or: docker compose exec bot php bin/webhook.php set
composer webhook:info            # check pending_update_count and last_error_message
```

Without Docker, point any web server with PHP 8.2+ at the `public/` directory. Every request should go to `public/index.php`.

## Adding a command

Create a class in `src/Commands`:

```php
namespace App\Commands;

use App\Context;

final class DiceCommand implements Command
{
    public function name(): string
    {
        return 'dice';
    }

    public function description(): string
    {
        return 'Roll a dice: /dice or /dice 20';
    }

    public function handle(Context $ctx): void
    {
        $sides = max(2, (int) $ctx->args ?: 6);

        $ctx->reply("🎲 " . random_int(1, $sides));
    }
}
```

Register it in `App::bot()`:

```php
->addCommand(new DiceCommand())
```

That's it. It shows up in `/help`, and in the Telegram menu after the next `composer webhook:set`.

`Context` gives you the parsed `message` (chat id, user, language, text), `args` (the text after the command), the `api` for any other Bot API call and a `logger`. `$ctx->reply()` answers in the same chat, and in groups it answers as a reply to the original message.

For anything not wrapped, use the raw call:

```php
$ctx->api->call('sendPhoto', ['chat_id' => $ctx->message->chatId, 'photo' => 'https://...']);
```

## Project structure

```
public/index.php            webhook entry point, glue between PHP globals and WebhookHandler
bin/polling.php             long polling loop for development
bin/webhook.php             set / info / delete webhook
src/
├── App.php                 wiring: config, logger, API client, commands
├── Bot.php                 routes an Update to a Command
├── CommandParser.php       "/echo@bot hi" -> ["echo", "hi"]
├── Context.php             what a command handler gets
├── Config.php              reads and validates .env
├── Commands/               Start, Help, Echo
├── Http/WebhookHandler.php (method, secret, body) -> (status, body)
└── Telegram/               API client, Update and Message
```

Two decisions worth explaining:

- **`WebhookHandler` doesn't touch `$_SERVER` or `php://input`.** It takes three plain values and returns a status and a body. That keeps it fully testable, and moving to another runtime (RoadRunner, a framework controller) means changing only `public/index.php`.
- **`Bot` doesn't know where updates come from.** The webhook and polling feed it the same `Update` objects, so a command behaves the same locally and in production.

## Tests

```bash
composer test     # PHPUnit
composer stan     # PHPStan, level 8
```

The tests use a fake Telegram API that records what the bot tries to send, and real-looking updates from `tests/fixtures`. The webhook handler tests cover the secret check, bad bodies, the health check and the "always answer 200" behaviour.

CI also builds the Docker image, starts it and checks that it answers the health check and rejects a request with a wrong secret.

## License

[MIT](LICENSE). Use it as the base for your own bots.
