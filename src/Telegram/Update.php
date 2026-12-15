<?php

declare(strict_types=1);

namespace App\Telegram;

final class Update
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly int $id,
        public readonly ?Message $message,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!is_int($data['update_id'] ?? null)) {
            throw new \InvalidArgumentException('Not a Telegram update: update_id is missing');
        }

        // Edited messages are handled like new ones. That's usually what you want
        // for commands; change it here if it isn't.
        $message = $data['message'] ?? $data['edited_message'] ?? null;

        return new self(
            id: $data['update_id'],
            message: is_array($message) ? Message::fromArray($message) : null,
            raw: $data,
        );
    }

    /**
     * message, edited_message, callback_query, my_chat_member...
     */
    public function type(): string
    {
        foreach (array_keys($this->raw) as $key) {
            if ($key !== 'update_id') {
                return (string) $key;
            }
        }

        return 'unknown';
    }
}
