<?php

declare(strict_types=1);

namespace App\Commands;

use App\Context;

interface Command
{
    /** Without the slash: "start", "help". Lowercase latin, digits and underscores. */
    public function name(): string;

    /** Shown in /help and in the Telegram command menu. */
    public function description(): string;

    public function handle(Context $ctx): void;
}
