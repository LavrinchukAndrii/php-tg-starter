<?php

/**
 * Manage the webhook.
 *
 *   composer webhook:set      registers WEBHOOK_URL + secret and the command menu
 *   composer webhook:info     shows what Telegram thinks (pending updates, last error)
 *   composer webhook:delete
 */

declare(strict_types=1);

use App\App;
use App\Telegram\TelegramException;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = App::boot(dirname(__DIR__));
$args = $_SERVER['argv'] ?? [];
$action = $args[1] ?? 'info';

try {
    switch ($action) {
        case 'set':
            $url = $app->config->webhookUrl;
            if ($url === null || !str_starts_with($url, 'https://')) {
                fwrite(STDERR, "Set WEBHOOK_URL in .env, it has to be https://\n");
                exit(1);
            }

            $params = [
                'url' => $url,
                'allowed_updates' => ['message', 'edited_message'],
                'drop_pending_updates' => in_array('--drop-pending', $args, true),
            ];
            if ($app->config->webhookSecret !== null) {
                $params['secret_token'] = $app->config->webhookSecret;
            } else {
                fwrite(STDERR, "Warning: WEBHOOK_SECRET is empty, anyone who knows the URL can send fake updates\n");
            }

            $app->api->call('setWebhook', $params);

            // Keeps the "/" menu in Telegram in sync with the registered commands.
            $app->api->call('setMyCommands', [
                'commands' => array_map(
                    static fn ($c): array => ['command' => $c->name(), 'description' => $c->description()],
                    $app->bot->commands(),
                ),
            ]);

            echo "Webhook set to {$url}\n";
            echo 'Commands: /' . implode(', /', array_map(static fn ($c) => $c->name(), $app->bot->commands())) . "\n";
            break;

        case 'delete':
            $app->api->call('deleteWebhook');
            echo "Webhook deleted\n";
            break;

        case 'info':
            $info = $app->api->call('getWebhookInfo');
            echo json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
            break;

        default:
            fwrite(STDERR, "Usage: php bin/webhook.php set|info|delete [--drop-pending]\n");
            exit(1);
    }
} catch (TelegramException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
