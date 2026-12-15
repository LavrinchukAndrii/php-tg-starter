<?php

declare(strict_types=1);

namespace App\Telegram;

final class TelegramException extends \RuntimeException
{
    public function __construct(
        public readonly string $method,
        string $description,
        int $errorCode = 0,
        /** Set on 429, seconds to wait before retrying. */
        public readonly ?int $retryAfter = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct("{$method}: {$description}", $errorCode, $previous);
    }
}
