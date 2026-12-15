<?php

declare(strict_types=1);

namespace App\Tests;

use App\App;
use App\Http\WebhookHandler;
use App\Tests\Support\FakeTelegramApi;
use App\Tests\Support\Fixtures;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

final class WebhookHandlerTest extends TestCase
{
    private const SECRET = 'test_secret_123';

    private FakeTelegramApi $api;

    private TestHandler $log;

    private WebhookHandler $handler;

    protected function setUp(): void
    {
        $this->api = new FakeTelegramApi();
        $this->log = new TestHandler();
        $logger = new Logger('test', [$this->log]);

        $this->handler = new WebhookHandler(App::bot($this->api, $logger), $logger, self::SECRET);
    }

    public function testHandlesValidUpdate(): void
    {
        [$status] = $this->handler->handle('POST', self::SECRET, Fixtures::json('private_start'));

        self::assertSame(200, $status);
        self::assertCount(1, $this->api->sent);
    }

    public function testRejectsWrongOrMissingSecret(): void
    {
        self::assertSame(403, $this->handler->handle('POST', 'guess', Fixtures::json('private_start'))[0]);
        self::assertSame(403, $this->handler->handle('POST', null, Fixtures::json('private_start'))[0]);
        self::assertSame([], $this->api->sent);
        self::assertTrue($this->log->hasWarningThatContains('wrong secret'));
    }

    public function testNoSecretConfiguredMeansNoCheck(): void
    {
        $handler = new WebhookHandler(App::bot($this->api, new Logger('t')), new Logger('t'), null);

        self::assertSame(200, $handler->handle('POST', null, Fixtures::json('private_start'))[0]);
    }

    public function testHealthCheck(): void
    {
        self::assertSame([200, '{"status":"ok"}'], $this->handler->handle('GET', null, ''));
    }

    public function testOtherMethods(): void
    {
        self::assertSame(405, $this->handler->handle('PUT', self::SECRET, '{}')[0]);
    }

    public function testBadBodies(): void
    {
        self::assertSame(400, $this->handler->handle('POST', self::SECRET, 'not json')[0]);
        self::assertSame(400, $this->handler->handle('POST', self::SECRET, '{"message":{}}')[0]);
    }

    public function testFailureStillReturns200SoTelegramDoesNotRetryForever(): void
    {
        $this->api->failWith = new \RuntimeException('Telegram is down');

        [$status] = $this->handler->handle('POST', self::SECRET, Fixtures::json('private_start'));

        self::assertSame(200, $status);
        self::assertTrue($this->log->hasErrorThatContains('Failed to handle update'));
    }
}
