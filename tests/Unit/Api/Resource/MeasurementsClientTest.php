<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\MeasurementsClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

final class MeasurementsClientTest extends ResourceClientTestCase
{
    public function test_save_returns_first_result_row(): void
    {
        $this->queueFixture('measurements-save.json');
        $client = new MeasurementsClient($this->factory);

        $result = $client->save($this->account, [
            'id' => 123,
            'length' => 100,
            'width' => 50,
            'height' => 20,
            'weight' => 1500,
        ]);

        self::assertSame(123, $result['id']);
        self::assertSame(100, $result['length']);
    }

    public function test_save_propagates_api_error(): void
    {
        $this->queueFixture('error-envelope.json');
        $client = new MeasurementsClient($this->factory);

        $this->expectException(ApiException::class);
        $client->save($this->account, ['id' => 1]);
    }
}
