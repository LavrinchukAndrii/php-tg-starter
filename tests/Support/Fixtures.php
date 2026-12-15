<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Telegram\Update;

final class Fixtures
{
    public static function json(string $name): string
    {
        $json = file_get_contents(__DIR__ . "/../fixtures/{$name}.json");
        if ($json === false) {
            throw new \RuntimeException("No fixture {$name}");
        }

        return $json;
    }

    public static function update(string $name): Update
    {
        /** @var array<string, mixed> $data */
        $data = json_decode(self::json($name), true, 512, JSON_THROW_ON_ERROR);

        return Update::fromArray($data);
    }

    /**
     * A private text message, for quick one-off cases.
     */
    public static function text(string $text, string $chatType = 'private'): Update
    {
        return Update::fromArray([
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 7, 'first_name' => 'Test'],
                'chat' => ['id' => $chatType === 'private' ? 7 : -100, 'type' => $chatType],
                'text' => $text,
            ],
        ]);
    }
}
