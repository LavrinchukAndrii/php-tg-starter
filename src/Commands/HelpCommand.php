<?php

declare(strict_types=1);

namespace App\Commands;

use App\Context;

final class HelpCommand implements Command
{
    /**
     * @param \Closure(): list<Command> $commands lazy, so /help always sees every registered command
     */
    public function __construct(private readonly \Closure $commands)
    {
    }

    public function name(): string
    {
        return 'help';
    }

    public function description(): string
    {
        return 'List of commands';
    }

    public function handle(Context $ctx): void
    {
        $lines = array_map(
            static fn (Command $c): string => "/{$c->name()} — " . htmlspecialchars($c->description()),
            ($this->commands)(),
        );

        $ctx->reply("<b>Commands</b>\n\n" . implode("\n", $lines), ['parse_mode' => 'HTML']);
    }
}
