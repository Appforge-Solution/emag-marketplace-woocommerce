<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Http;

use AppForge\EmagWooCommerce\Http\FakeHttpClient;
use AppForge\EmagWooCommerce\Http\HttpException;
use AppForge\EmagWooCommerce\Http\HttpRequest;
use AppForge\EmagWooCommerce\Http\HttpResponse;
use PHPUnit\Framework\TestCase;

final class FakeHttpClientTest extends TestCase
{
    public function test_returns_queued_responses_in_order(): void
    {
        $client = new FakeHttpClient();
        $client->queueResponse(new HttpResponse(200, [], '{"a":1}'));
        $client->queueResponse(new HttpResponse(201, [], '{"b":2}'));

        $req1 = new HttpRequest('POST', 'https://example.test/1', [], 'x');
        $req2 = new HttpRequest('POST', 'https://example.test/2', [], 'y');

        $r1 = $client->send($req1);
        $r2 = $client->send($req2);

        self::assertSame(200, $r1->status);
        self::assertSame('{"a":1}', $r1->body);
        self::assertSame(201, $r2->status);

        self::assertCount(2, $client->recordedRequests());
        self::assertSame('https://example.test/1', $client->recordedRequests()[0]->url);
    }

    public function test_throws_when_queue_empty(): void
    {
        $client = new FakeHttpClient();
        $this->expectException(HttpException::class);
        $client->send(new HttpRequest('POST', 'https://example.test', [], ''));
    }

    public function test_can_queue_exception(): void
    {
        $client = new FakeHttpClient();
        $client->queueException(new HttpException('boom'));

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('boom');
        $client->send(new HttpRequest('POST', 'https://example.test', [], ''));
    }
}
