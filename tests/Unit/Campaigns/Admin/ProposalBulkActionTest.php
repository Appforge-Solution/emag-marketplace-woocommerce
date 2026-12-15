<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Campaigns\Admin;

use AppForge\EmagWooCommerce\Campaigns\Admin\ProposalBulkAction;
use AppForge\EmagWooCommerce\Campaigns\CampaignProposalService;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class ProposalBulkActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_parse_id_list')->returnArg();
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html')->alias(static fn(string $s): string => $s);
        Functions\when('esc_attr')->alias(static fn(string $s): string => $s);
        Functions\when('esc_url')->alias(static fn(string $s): string => $s);
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('check_admin_referer')->justReturn(true);
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://site.test/wp-admin/' . $p);
        Functions\when('add_query_arg')->alias(static fn(array $a, string $u): string => $u . '?' . http_build_query($a));
        Functions\when('wp_nonce_url')->alias(static fn(string $u, string $a): string => $u . '&_wpnonce=x');
        Functions\when('wp_nonce_field')->justReturn('');
        Functions\when('wp_safe_redirect')->alias(static fn(string $u): bool => throw new \RuntimeException('redirected'));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_handle_calls_service_for_each_valid_id(): void
    {
        $calls = [];
        $service = new class($calls) extends CampaignProposalService {
            /** @var list<array{int,int,float}> */
            public array $calls;
            public function __construct(array &$calls)
            {
                $this->calls = &$calls;
            }
            public function propose(int $listing_id, int $campaign_id, float $sale_price, int $stock): array
            {
                $this->calls[] = [$listing_id, $campaign_id, $sale_price];
                return ['status' => 'ok'];
            }
        };

        $_POST = [
            'listing_ids' => ['1', '2', 'bad', '0'],
            'campaign_id' => '10',
            'sale_price' => '99.99', 'stock' => '10',
        ];

        $action = new ProposalBulkAction($service, new NullLogger());
        try {
            $action->handle();
        } catch (\RuntimeException) {
        }
        $_POST = [];

        self::assertCount(2, $calls);
        self::assertSame([1, 10, 99.99], $calls[0]);
    }

    public function test_render_confirmation_form_includes_ids(): void
    {
        $service = new class extends CampaignProposalService {
            public function __construct()
            {
            }
        };
        $action = new ProposalBulkAction($service, new NullLogger());

        ob_start();
        $action->renderConfirmationForm([5, 6, 7]);
        $out = (string) ob_get_clean();

        self::assertStringContainsString('value="5"', $out);
        self::assertStringContainsString('value="6"', $out);
        self::assertStringContainsString('value="7"', $out);
        self::assertStringContainsString('campaign_id', $out);
    }
}
