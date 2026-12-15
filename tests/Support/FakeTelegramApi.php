<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Telegram\TelegramApi;

final class FakeTelegramApi implements TelegramApi
{
    /** @var list<array{chat_id: int|string, text: string, options: array<string, mixed>}> */
    public array $sent = [];

    /** @var list<array{string, array<string, mixed>}> */
    public array $calls = [];

    public ?\Throwable $failWith = null;

    public function sendMessage(int|string $chatId, string $text, array $options = []): array
    {
        if ($this->failWith !== null) {
            throw $this->failWith;
        }

        $this->sent[] = ['chat_id' => $chatId, 'text' => $text, 'options' => $options];

        return ['message_id' => count($this->sent)];
    }

    public function call(string $method, array $params = []): mixed
    {
        $this->calls[] = [$method, $params];

        return true;
    }

    /**
     * @return array{chat_id: int|string, text: string, options: array<string, mixed>}
     */
    public function lastSent(): array
    {
        $last = end($this->sent);
        if ($last === false) {
            throw new \LogicException('Nothing was sent');
        }

        return $last;
    }
}
