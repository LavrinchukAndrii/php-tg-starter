<?php

/**
 * Long polling for local development: no public URL, no HTTPS, no ngrok.
 *
 *   composer polling
 *
 * Telegram doesn't allow polling while a webhook is set, so it's removed first.
 * Run `composer webhook:set` again when you deploy.
 */

declare(strict_types=1);

use App\App;
use App\Telegram\TelegramException;
use App\Telegram\Update;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = App::boot(dirname(__DIR__));
$log = $app->logger;

$me = $app->api->call('getMe');
$username = is_array($me) && is_string($me['username'] ?? null) ? $me['username'] : null;
$bot = App::bot($app->api, $log, $username);

$app->api->call('deleteWebhook');
$log->info("Polling as @{$username}. Ctrl+C to stop.");

$running = true;
if (function_exists('pcntl_signal')) {
    pcntl_async_signals(true);
    $stop = static function () use (&$running, $log): void {
        $log->info('Stopping after the current request...');
        $running = false;
    };
    pcntl_signal(SIGINT, $stop);
    pcntl_signal(SIGTERM, $stop);
}

$offset = 0;

while ($running) {
    try {
        $updates = $app->api->call('getUpdates', [
            'offset' => $offset,
            'timeout' => 30,
            'allowed_updates' => ['message', 'edited_message'],
        ]);
    } catch (TelegramException $e) {
        if ($e->getCode() === 409) {
            $log->error('Another instance is already polling this bot (or a webhook got set again). Exiting.');
            exit(1);
        }

        $wait = $e->retryAfter ?? 5;
        $log->warning("getUpdates failed: {$e->getMessage()}. Retrying in {$wait}s");
        sleep($wait);
        continue;
    }

    foreach (is_array($updates) ? $updates : [] as $raw) {
        if (!is_array($raw)) {
            continue;
        }

        /** @var array<string, mixed> $raw */
        $update = Update::fromArray($raw);
        $offset = $update->id + 1;

        try {
            $bot->handle($update);
        } catch (\Throwable $e) {
            // Same idea as in the webhook: one bad update shouldn't stop the bot.
            $log->error('Failed to handle update', ['update_id' => $update->id, 'exception' => $e]);
        }
    }
}
