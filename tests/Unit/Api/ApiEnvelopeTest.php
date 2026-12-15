<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api;

use AppForge\EmagWooCommerce\Api\Dto\ApiEnvelope;
use PHPUnit\Framework\TestCase;

final class ApiEnvelopeTest extends TestCase
{
    public function test_from_array_with_full_success_envelope(): void
    {
        $envelope = ApiEnvelope::fromArray([
            'isError' => false,
            'messages' => ['ok'],
            'errors' => [],
            'results' => [
                ['id' => 1, 'name' => 'Alpha'],
                ['id' => 2, 'name' => 'Beta'],
            ],
        ]);

        self::assertFalse($envelope->isError);
        self::assertSame(['ok'], $envelope->messages);
        self::assertSame([], $envelope->errors);
        self::assertCount(2, $envelope->results);
        self::assertSame(1, $envelope->results[0]['id']);
    }

    public function test_from_array_with_error_envelope(): void
    {
        $envelope = ApiEnvelope::fromArray([
            'isError' => true,
            'messages' => ['Bad input'],
            'errors' => ['invalid'],
            'results' => [],
        ]);

        self::assertTrue($envelope->isError);
        self::assertSame(['Bad input'], $envelope->messages);
        self::assertSame(['invalid'], $envelope->errors);
        self::assertSame([], $envelope->results);
    }

    public function test_missing_keys_default_sensibly(): void
    {
        $envelope = ApiEnvelope::fromArray([]);

        self::assertTrue($envelope->isError);
        self::assertSame([], $envelope->messages);
        self::assertSame([], $envelope->errors);
        self::assertSame([], $envelope->results);
    }

    public function test_non_list_results_are_filtered_to_arrays(): void
    {
        $envelope = ApiEnvelope::fromArray([
            'isError' => false,
            'results' => [
                ['id' => 1],
                'not-an-array',
                ['id' => 2],
            ],
        ]);

        self::assertCount(2, $envelope->results);
        self::assertSame(1, $envelope->results[0]['id']);
        self::assertSame(2, $envelope->results[1]['id']);
    }

    public function test_only_boolean_false_is_success(): void
    {
        $envelope = ApiEnvelope::fromArray(['isError' => 1]);
        self::assertTrue($envelope->isError);

        $envelope = ApiEnvelope::fromArray(['isError' => '0']);
        self::assertTrue($envelope->isError);
    }
}
