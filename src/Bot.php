<?php

declare(strict_types=1);

namespace App;

use App\Commands\Command;
use App\Telegram\TelegramApi;
use App\Telegram\Update;
use Psr\Log\LoggerInterface;

/**
 * Takes an update, finds the command and runs it. Doesn't care whether the
 * update came from a webhook or from long polling.
 */
final class Bot
{
    /** @var array<string, Command> */
    private array $commands = [];

    public function __construct(
        private readonly TelegramApi $api,
        private readonly LoggerInterface $logger,
        private readonly ?string $username = null,
    ) {
    }

    public function addCommand(Command $command): self
    {
        if (!preg_match('/^[a-z0-9_]{1,32}$/', $command->name())) {
            throw new \InvalidArgumentException("Telegram won't accept command name \"{$command->name()}\"");
        }

        $this->commands[$command->name()] = $command;

        return $this;
    }

    /**
     * @return list<Command>
     */
    public function commands(): array
    {
        return array_values($this->commands);
    }

    public function handle(Update $update): void
    {
        $message = $update->message;

        if ($message === null || $message->text === '') {
            $this->logger->debug('Skipping update', ['update_id' => $update->id, 'type' => $update->type()]);

            return;
        }

        $parsed = CommandParser::parse($message->text, $this->username);

        if ($parsed === null) {
            $this->onText(new Context($update, $message, $message->text, $this->api, $this->logger));

            return;
        }

        [$name, $args] = $parsed;
        $context = new Context($update, $message, $args, $this->api, $this->logger);

        $this->logger->info('Command', ['command' => $name, 'chat_id' => $message->chatId, 'user_id' => $message->fromId]);

        $command = $this->commands[$name] ?? null;
        if ($command === null) {
            // In groups other bots' commands fly around all the time, stay quiet there.
            if ($message->isPrivate()) {
                $context->reply("I don't know /{$name}. Try /help");
            }

            return;
        }

        $command->handle($context);
    }

    /**
     * Plain text, not a command. This is where a real bot would do its thing.
     */
    private function onText(Context $ctx): void
    {
        if ($ctx->message->isPrivate()) {
            $ctx->reply('I only understand commands for now. Send /help to see them.');
        }
    }
}
