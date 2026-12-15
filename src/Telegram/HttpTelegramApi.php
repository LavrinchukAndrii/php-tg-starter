<?php

declare(strict_types=1);

namespace App\Telegram;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class HttpTelegramApi implements TelegramApi
{
    private readonly ClientInterface $http;

    public function __construct(
        #[\SensitiveParameter] private readonly string $token,
        ?ClientInterface $http = null,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
        // getUpdates holds the connection for up to `timeout` seconds,
        // so the HTTP timeout has to be longer than that.
        $this->http = $http ?? new Client(['timeout' => 40, 'connect_timeout' => 5]);
    }

    public function sendMessage(int|string $chatId, string $text, array $options = []): array
    {
        $message = $this->call('sendMessage', ['chat_id' => $chatId, 'text' => $text] + $options);

        /** @var array<string, mixed> */
        return is_array($message) ? $message : [];
    }

    public function call(string $method, array $params = []): mixed
    {
        try {
            $response = $this->http->request('POST', "https://api.telegram.org/bot{$this->token}/{$method}", [
                'json' => $params === [] ? new \stdClass() : $params,
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            // The token is part of the URL, never let it reach the logs.
            throw new TelegramException($method, $this->hideToken($e->getMessage()), 0, null, null);
        }

        $body = json_decode((string) $response->getBody(), true);

        if (!is_array($body) || ($body['ok'] ?? false) !== true) {
            $description = is_array($body) && is_string($body['description'] ?? null)
                ? $body['description']
                : 'HTTP ' . $response->getStatusCode();
            $retryAfter = is_array($body) && is_int($body['parameters']['retry_after'] ?? null)
                ? $body['parameters']['retry_after']
                : null;

            $this->logger->warning('Telegram API error', ['method' => $method, 'error' => $description]);

            throw new TelegramException($method, $description, $response->getStatusCode(), $retryAfter);
        }

        return $body['result'] ?? null;
    }

    private function hideToken(string $text): string
    {
        return str_replace($this->token, '***', $text);
    }
}
