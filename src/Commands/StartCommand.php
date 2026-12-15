<?php

declare(strict_types=1);

namespace App\Commands;

use App\Context;

final class StartCommand implements Command
{
    public function name(): string
    {
        return 'start';
    }

    public function description(): string
    {
        return 'Start the bot';
    }

    public function handle(Context $ctx): void
    {
        $name = htmlspecialchars($ctx->message->fromName);

        $text = $ctx->message->languageCode === 'uk'
            ? "Привіт, <b>{$name}</b>! 👋\n\nЯ шаблонний бот. Надішли /help, щоб побачити, що я вмію."
            : "Hi, <b>{$name}</b>! 👋\n\nI'm a starter bot. Send /help to see what I can do.";

        $ctx->reply($text, ['parse_mode' => 'HTML']);
    }
}
