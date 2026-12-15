<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders\Callback;

use AppForge\EmagWooCommerce\Orders\Callback\CallbackController;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WP_REST_Request;

final class CallbackControllerTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

    /** @var list<array{hook:string, args:array<int, mixed>, group:string}> */
    private array $enqueued = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $store = &$this->options;
        Functions\when('get_option')->alias(static function (string $n, mixed $d = false) use (&$store): mixed {
            return array_key_exists($n, $store) ? $store[$n] : $d;
        });
        Functions\when('update_option')->alias(static function (string $n, mixed $v, mixed $autoload = null) use (&$store): bool {
            $store[$n] = $v;
            return true;
        });
        Functions\when('wp_generate_password')->alias(static fn(int $len, bool $a = true): string => str_repeat('x', $len));
        Functions\when('__')->alias(static fn(string $s): string => $s);

        $enqueued = &$this->enqueued;
        Functions\when('as_enqueue_async_action')->alias(static function (string $hook, array $args, string $group) use (&$enqueued): int {
            $enqueued[] = ['hook' => $hook, 'args' => $args, 'group' => $group];
            return 1;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_secret_is_generated_on_first_access_and_stable_thereafter(): void
    {
        $controller = new CallbackController(new NullLogger());
        $first  = $controller->secret();
        $second = $controller->secret();

        self::assertNotSame('', $first);
        self::assertSame($first, $second);
    }

    public function test_permission_callback_accepts_matching_secret(): void
    {
        $controller = new CallbackController(new NullLogger());
        $secret = $controller->secret();

        $request = new WP_REST_Request();
        $request->headers['X-Emag-Secret'] = $secret;

        self::assertTrue($controller->permissionCallback($request));
    }

    public function test_permission_callback_rejects_missing_or_wrong_secret(): void
    {
        $controller = new CallbackController(new NullLogger());
        $controller->secret();

        $request = new WP_REST_Request();
        $request->headers['X-Emag-Secret'] = 'wrong';

        $result = $controller->permissionCallback($request);
        self::assertInstanceOf(\WP_Error::class, $result);
    }

    public function test_callback_enqueues_async_action_and_returns_202(): void
    {
        $controller = new CallbackController(new NullLogger());

        $request = new WP_REST_Request();
        $request->params['event'] = 'order.updated';
        $request->json = ['account_id' => 42, 'emag_order_id' => 1001];

        $response = $controller->callback($request);

        self::assertSame(202, $response->get_status());
        self::assertCount(1, $this->enqueued);
        self::assertSame(CallbackController::HOOK, $this->enqueued[0]['hook']);
        self::assertSame('order.updated', $this->enqueued[0]['args'][0]);
    }

    public function test_register_routes_hooks_via_register_rest_route(): void
    {
        $registered = [];
        Functions\when('register_rest_route')->alias(static function (string $ns, string $route, array $args) use (&$registered): void {
            $registered[] = ['ns' => $ns, 'route' => $route];
        });

        (new CallbackController(new NullLogger()))->registerRoutes();

        self::assertCount(1, $registered);
        self::assertSame('emag/v1', $registered[0]['ns']);
        self::assertStringContainsString('callback', $registered[0]['route']);
    }
}
