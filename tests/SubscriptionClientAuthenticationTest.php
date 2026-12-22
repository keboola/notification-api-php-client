<?php

declare(strict_types=1);

namespace Keboola\NotificationClient\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Keboola\ApiClientBase\Auth\BearerTokenAuthenticator;
use Keboola\NotificationClient\SubscriptionClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class SubscriptionClientAuthenticationTest extends TestCase
{
    public function testStorageTokenIsSentInStorageHeader(): void
    {
        $history = [];
        $client = new SubscriptionClient(
            'http://example.com/',
            'testToken',
            requestHandler: $this->createHandler($history),
        );
        $client->deleteSubscription('123');

        self::assertCount(1, $history);
        /** @var RequestInterface $request */
        $request = $history[0]['request'];
        self::assertSame('testToken', $request->getHeaderLine('X-StorageApi-Token'));
        self::assertFalse($request->hasHeader('Authorization'));
    }

    public function testAuthenticatorReplacesStorageTokenHeader(): void
    {
        $history = [];
        $client = new SubscriptionClient(
            'http://example.com/',
            new BearerTokenAuthenticator('testBearer', '123'),
            requestHandler: $this->createHandler($history),
        );
        $client->deleteSubscription('123');

        self::assertCount(1, $history);
        /** @var RequestInterface $request */
        $request = $history[0]['request'];
        self::assertSame('Bearer testBearer', $request->getHeaderLine('Authorization'));
        self::assertSame('123', $request->getHeaderLine('X-KBC-ProjectId'));
        self::assertFalse($request->hasHeader('X-StorageApi-Token'));
    }

    /**
     * @param array<mixed> $history
     */
    private function createHandler(array &$history): HandlerStack
    {
        $stack = HandlerStack::create(Middleware::history($history)(new MockHandler([new Response(204)])));

        return $stack;
    }
}
