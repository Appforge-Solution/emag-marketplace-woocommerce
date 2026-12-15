<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\CampaignProposalsClient;
use AppForge\EmagWooCommerce\Api\Resource\SmartDealsClient;

final class CampaignClientsTest extends ResourceClientTestCase
{
    public function test_campaign_proposal_save(): void
    {
        $this->queueFixture('campaign-proposal-save.json');
        $client = new CampaignProposalsClient($this->factory);
        $result = $client->save($this->account, ['campaign_id' => 42, 'id' => 500001, 'stock' => 10, 'sale_price' => 99.0]);
        self::assertSame(42, $result['campaign_id']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/campaign_proposals/save', $recorded[0]->url);
    }

    public function test_smart_deals_price_check(): void
    {
        $this->queueFixture('smart-deals-price-check.json');
        $client = new SmartDealsClient($this->factory);
        $row = $client->priceCheck($this->account, 500001);
        self::assertNotNull($row);
        self::assertSame(199.0, $row['target_price']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/smart-deals-price-check?productId=500001', $recorded[0]->url);
    }
}
