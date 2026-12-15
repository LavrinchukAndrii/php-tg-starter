<?php

declare(strict_types=1);

namespace App;

final class CommandParser
{
    /**
     * "/echo hi"            -> ["echo", "hi"]
     * "/Echo@my_bot hi"     -> ["echo", "hi"]     (if my_bot is us)
     * "/echo@other_bot hi"  -> null                (meant for someone else)
     * "hello"               -> null
     *
     * @return array{string, string}|null [command, arguments]
     */
    public static function parse(string $text, ?string $botUsername = null): ?array
    {
        if (!preg_match('~^/([A-Za-z0-9_]{1,32})(?:@([A-Za-z0-9_]{3,64}))?(?:\s+(.*))?$~su', trim($text), $m)) {
            return null;
        }

        $mention = $m[2] ?? '';
        if ($mention !== '' && $botUsername !== null && strcasecmp($mention, ltrim($botUsername, '@')) !== 0) {
            return null;
        }

        return [strtolower($m[1]), trim($m[3] ?? '')];
    }
}
