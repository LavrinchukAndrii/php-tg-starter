<?php

declare(strict_types=1);

use App\App;

require dirname(__DIR__) . '/vendor/autoload.php';

header('Content-Type: application/json');

try {
    $app = App::boot(dirname(__DIR__));
} catch (\Throwable $e) {
    error_log('Bot failed to boot: ' . $e->getMessage());
    http_response_code(500);
    echo '{"error":"misconfigured"}';

    return;
}

$secret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? null;

[$status, $body] = $app->webhook()->handle(
    is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET',
    is_string($secret) ? $secret : null,
    (string) file_get_contents('php://input'),
);

http_response_code($status);
echo $body;
