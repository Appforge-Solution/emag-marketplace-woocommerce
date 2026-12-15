<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Exceptions;

use AppForge\EmagWooCommerce\Exceptions\AccountInactiveException;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Exceptions\ConfigurationException;
use AppForge\EmagWooCommerce\Exceptions\EmagException;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

final class EmagExceptionTest extends TestCase
{
    public function test_all_exceptions_extend_root(): void
    {
        self::assertTrue(is_subclass_of(ApiException::class, EmagException::class));
        self::assertTrue(is_subclass_of(RateLimitException::class, ApiException::class));
        self::assertTrue(is_subclass_of(ValidationException::class, EmagException::class));
        self::assertTrue(is_subclass_of(AccountInactiveException::class, EmagException::class));
        self::assertTrue(is_subclass_of(ConfigurationException::class, EmagException::class));
    }

    public function test_api_exception_carries_payload(): void
    {
        $ex = new ApiException('Bad thing', 422, ['errors' => ['x']], 'resource/action');

        self::assertSame('Bad thing', $ex->getMessage());
        self::assertSame(422, $ex->httpStatus());
        self::assertSame(['errors' => ['x']], $ex->payload());
        self::assertSame('resource/action', $ex->endpoint());
    }

    public function test_rate_limit_exception_retry_after(): void
    {
        $ex = new RateLimitException('Slow down', 60, 'product_offer/save');

        self::assertSame(60, $ex->retryAfterSeconds());
        self::assertSame('product_offer/save', $ex->endpoint());
    }

    public function test_validation_exception_collects_errors(): void
    {
        $ex = new ValidationException(['name' => ['required'], 'ean' => ['invalid']]);

        self::assertSame(['name' => ['required'], 'ean' => ['invalid']], $ex->errors());
        self::assertStringContainsString('name', $ex->getMessage());
    }
}
