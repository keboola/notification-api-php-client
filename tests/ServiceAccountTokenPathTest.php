<?php

declare(strict_types=1);

namespace Keboola\NotificationClient\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Keboola\NotificationClient\EventsClient;
use Keboola\NotificationClient\Requests\Event;
use PHPUnit\Framework\TestCase;

class ServiceAccountTokenPathTest extends TestCase
{
    public function testTheTokenOfTheGivenFileIsSent(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'token');
        self::assertNotSame('', $file);
        file_put_contents($file, "token-of-the-file\n");
        $mock = new MockHandler([new Response(200)]);

        try {
            $client = new EventsClient(
                'http://example.com/',
                requestHandler: HandlerStack::create($mock),
                serviceAccountTokenPath: $file,
            );
            $event = $this->createMock(Event::class);
            $event->method('getEventType')->willReturn('job-failed');
            $event->method('jsonSerialize')->willReturn([]);
            $client->postEvent($event);
        } finally {
            unlink($file);
        }

        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('Bearer token-of-the-file', $request->getHeaderLine('X-Kubernetes-Authorization'));
    }
}
