<?php

declare(strict_types=1);

namespace App\Http;

use App\Bot;
use App\Telegram\Update;
use Psr\Log\LoggerInterface;

/**
 * Plain function of (method, secret header, body) -> (status, body), so it's
 * testable without a web server. public/index.php just glues it to PHP globals.
 */
final class WebhookHandler
{
    public function __construct(
        private readonly Bot $bot,
        private readonly LoggerInterface $logger,
        #[\SensitiveParameter] private readonly ?string $secret = null,
    ) {
    }

    /**
     * @return array{int, string}
     */
    public function handle(string $method, ?string $secretHeader, string $body): array
    {
        if ($method === 'GET') {
            // Health check for Docker / uptime monitors.
            return [200, '{"status":"ok"}'];
        }

        if ($method !== 'POST') {
            return [405, '{"error":"method not allowed"}'];
        }

        if ($this->secret !== null && $this->secret !== '' && !hash_equals($this->secret, (string) $secretHeader)) {
            $this->logger->warning('Webhook call with a wrong secret token');

            return [403, '{"error":"forbidden"}'];
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            return [400, '{"error":"invalid json"}'];
        }

        try {
            $update = Update::fromArray($data);
        } catch (\InvalidArgumentException $e) {
            return [400, json_encode(['error' => $e->getMessage()], JSON_THROW_ON_ERROR)];
        }

        try {
            $this->bot->handle($update);
        } catch (\Throwable $e) {
            // Still answer 200. Otherwise Telegram keeps re-sending the same
            // update, it keeps failing, and every newer update waits behind it.
            $this->logger->error('Failed to handle update', [
                'update_id' => $update->id,
                'exception' => $e,
            ]);
        }

        return [200, '{"ok":true}'];
    }
}
