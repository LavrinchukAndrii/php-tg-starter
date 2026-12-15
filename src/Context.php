<?php

declare(strict_types=1);

namespace App;

use App\Telegram\Message;
use App\Telegram\TelegramApi;
use App\Telegram\Update;
use Psr\Log\LoggerInterface;

/**
 * Everything a command handler needs, so handlers don't depend on the Bot itself.
 */
final class Context
{
    public function __construct(
        public readonly Update $update,
        public readonly Message $message,
        /** Text after the command, trimmed. "/echo  hi there" -> "hi there" */
        public readonly string $args,
        public readonly TelegramApi $api,
        public readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Sends a message to the same chat. In groups it's sent as a reply,
     * otherwise it's unclear who the bot is answering.
     *
     * @param array<string, mixed> $options
     */
    public function reply(string $text, array $options = []): void
    {
        if (!$this->message->isPrivate()) {
            $options += ['reply_parameters' => ['message_id' => $this->message->id, 'allow_sending_without_reply' => true]];
        }

        $this->api->sendMessage($this->message->chatId, $text, $options);
    }
}
