<?php

declare(strict_types=1);

namespace App\Telegram;

/**
 * The few Bot API methods the bot needs. An interface so tests can swap
 * in a fake and record what the bot tried to send.
 */
interface TelegramApi
{
    /**
     * @param array<string, mixed> $options parse_mode, reply_markup, reply_parameters...
     *
     * @return array<string, mixed> the sent Message
     */
    public function sendMessage(int|string $chatId, string $text, array $options = []): array;

    /**
     * Raw call for anything not wrapped above.
     *
     * @param array<string, mixed> $params
     */
    public function call(string $method, array $params = []): mixed;
}
