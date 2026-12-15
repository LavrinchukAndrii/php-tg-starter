<?php

declare(strict_types=1);

namespace App\Commands;

use App\Context;

/**
 * Not useful by itself, but it's the smallest example of a command with arguments.
 */
final class EchoCommand implements Command
{
    public function name(): string
    {
        return 'echo';
    }

    public function description(): string
    {
        return 'Repeat your text: /echo hello';
    }

    public function handle(Context $ctx): void
    {
        if ($ctx->args === '') {
            $ctx->reply('Usage: /echo <text>');

            return;
        }

        // No parse_mode on purpose: user text goes back exactly as typed.
        $ctx->reply($ctx->args);
    }
}
