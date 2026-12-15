<?php

declare(strict_types=1);

namespace App\Telegram;

/**
 * Only the fields the bot uses. The full raw update stays available on Update.
 */
final class Message
{
    public function __construct(
        public readonly int $id,
        public readonly int $chatId,
        public readonly string $chatType,
        public readonly ?int $fromId,
        public readonly string $fromName,
        public readonly ?string $languageCode,
        public readonly string $text,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $chat = $data['chat'] ?? null;
        if (!is_array($chat) || !is_int($chat['id'] ?? null) || !is_int($data['message_id'] ?? null)) {
            return null;
        }

        $from = is_array($data['from'] ?? null) ? $data['from'] : [];
        $name = trim(implode(' ', array_filter([
            is_string($from['first_name'] ?? null) ? $from['first_name'] : null,
            is_string($from['last_name'] ?? null) ? $from['last_name'] : null,
        ])));

        // Photos with captions are text too, as far as the bot is concerned.
        $text = $data['text'] ?? $data['caption'] ?? '';

        return new self(
            id: $data['message_id'],
            chatId: $chat['id'],
            chatType: is_string($chat['type'] ?? null) ? $chat['type'] : 'private',
            fromId: is_int($from['id'] ?? null) ? $from['id'] : null,
            fromName: $name !== '' ? $name : 'there',
            languageCode: is_string($from['language_code'] ?? null) ? $from['language_code'] : null,
            text: is_string($text) ? $text : '',
        );
    }

    public function isPrivate(): bool
    {
        return $this->chatType === 'private';
    }
}
