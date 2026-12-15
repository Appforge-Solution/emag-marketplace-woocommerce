<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Integration;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Orders\OrderImporter;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Plugin;
use PHPUnit\Framework\TestCase;

final class MarketplaceOrderTest extends TestCase
{
    public function test_order_mapping_precedes_ack_and_repeated_import_preserves_the_order(): void
    {
        $services = Plugin::instance()->container();
        $accounts = $services->get(AccountRepository::class);
        $maps = $services->get(OrderMapRepository::class);
        $importer = $services->get(OrderImporter::class);
        $password = bin2hex(random_bytes(16));
        $id = $accounts->create(new Account(null, 'Sample', Platform::HU, wp_generate_uuid4(), $password, true, 1, 0, null, 'UTC', null, null));
        self::assertSame($password, $accounts->find($id)->password);
        $calls = [];
        $mock = static function ($response, array $args, string $url) use (&$calls, $maps, $id) {
            $base = Platform::HU->apiUrl() . '/order/';
            if (!str_starts_with($url, $base)) {
                return $response;
            }
            $action = substr($url, strlen($base));
            $calls[] = $action;
            self::assertSame('POST', $args['method']);
            if ('acknowledge/1001' === $action) {
                self::assertNotNull($maps->findByEmagOrderId($id, 1001));
                $rows = [];
            } else {
                self::assertSame('read', $action);
                $rows = [
                    [
                        'id' => 1001, 'type' => 3, 'status' => count($calls) === 1 ? 1 : 2,
                        'payment_mode_id' => 1, 'is_complete' => 1, 'enforced_vendor_courier_accounts' => [],
                        'products' => [
                            ['id' => 1, 'name' => 'Item', 'status' => 1, 'quantity' => 2, 'sale_price' => 100, 'currency' => 'HUF', 'vat' => 0.27],
                            ['id' => 2, 'name' => 'Removed', 'status' => 0, 'quantity' => 1, 'sale_price' => 500],
                        ],
                        'vouchers' => [['voucher_id' => 5, 'status' => 1, 'sale_price' => -10, 'sale_price_vat' => -2.7]],
                    ],
                    ['id' => 1002, 'type' => 3, 'status' => 1, 'is_complete' => 0],
                    ['id' => 1003, 'type' => 3, 'status' => 99],
                ];
            }
            return ['response' => ['code' => 200], 'headers' => [], 'cookies' => [], 'body' => wp_json_encode(['isError' => false, 'results' => $rows])];
        };
        add_filter('pre_http_request', $mock, 10, 3);
        try {
            self::assertSame(1, $importer->run($id));
            $first = $maps->findByEmagOrderId($id, 1001);
            self::assertNotNull($first);
            self::assertSame(1, $importer->run($id));
            self::assertSame(['read', 'acknowledge/1001', 'read'], $calls);
            self::assertSame($first->wcOrderId, $maps->findByEmagOrderId($id, 1001)->wcOrderId);
            $order = wc_get_order($first->wcOrderId);
            self::assertSame('HUF', $order->get_currency());
            self::assertSame('processing', $order->get_status());
            self::assertCount(1, $order->get_items());
            self::assertSame([], $order->get_meta('_emag_enforced_couriers'));
            self::assertEqualsWithDelta(241.30, (float) $order->get_total(), 0.01);
        } finally {
            remove_filter('pre_http_request', $mock, 10);
            if (isset($first) && ($imported = wc_get_order($first->wcOrderId))) {
                $imported->delete(true);
            }
            $accounts->delete($id);
        }
    }
}
