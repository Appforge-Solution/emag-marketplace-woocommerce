<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders\Callback;

use AppForge\EmagWooCommerce\Orders\Callback\CallbackHandler;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CallbackHandlerTest extends TestCase
{
    /** @var list<array{hook:string, args:array<int, mixed>, group:string}> */
    private array $enqueued = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $options = [];
        Functions\when('get_option')->alias(static function (string $n, mixed $d = false) use (&$options): mixed {
            return $options[$n] ?? $d;
        });
        Functions\when('update_option')->alias(static fn(): bool => true);
        Functions\when('home_url')->justReturn('https://test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');

        $enqueued = &$this->enqueued;
        Functions\when('as_enqueue_async_action')->alias(static function (string $h, array $a, string $g) use (&$enqueued): int {
            $enqueued[] = ['hook' => $h, 'args' => $a, 'group' => $g];
            return 1;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function handler(): CallbackHandler
    {
        return new CallbackHandler(new NullLogger());
    }

    public function test_order_updated_schedules_sync(): void
    {
        $this->handler()->handle('order.updated', ['account_id' => 42]);

        self::assertCount(1, $this->enqueued);
        self::assertSame('emag/sync/orders', $this->enqueued[0]['hook']);
        self::assertSame([42], $this->enqueued[0]['args']);
    }

    public function test_unknown_event_does_not_enqueue(): void
    {
        $this->handler()->handle('unknown.event', ['account_id' => 42]);

        self::assertSame([], $this->enqueued);
    }

    public function test_missing_account_id_is_ignored(): void
    {
        $this->handler()->handle('order.updated', []);

        self::assertSame([], $this->enqueued);
    }
}
