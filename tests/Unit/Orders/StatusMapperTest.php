<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Enums\EmagOrderStatus;
use AppForge\EmagWooCommerce\Orders\StatusMapper;
use PHPUnit\Framework\TestCase;

final class StatusMapperTest extends TestCase
{
    /**
     * @dataProvider statusMap
     */
    public function test_emag_to_wc_maps_each_status(EmagOrderStatus $input, string $expected): void
    {
        self::assertSame($expected, (new StatusMapper())->emagToWc($input));
    }

    /**
     * @return array<string, array{0: EmagOrderStatus, 1: string}>
     */
    public static function statusMap(): array
    {
        return [
            'canceled' => [EmagOrderStatus::Canceled, 'cancelled'],
            'new' => [EmagOrderStatus::New, 'emag-new'],
            'in-progress' => [EmagOrderStatus::InProgress, 'processing'],
            'prepared' => [EmagOrderStatus::Prepared, 'emag-prepared'],
            'finalized' => [EmagOrderStatus::Finalized, 'completed'],
            'returned' => [EmagOrderStatus::Returned, 'emag-returned'],
        ];
    }
}
