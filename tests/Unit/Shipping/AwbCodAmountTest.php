<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Shipping\AwbService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AwbCodAmountTest extends TestCase
{
    public function test_natural_numbers_and_numeric_strings_are_accepted(): void
    {
        self::assertSame(19990.0, AwbService::codAmount(19990, 'HUF'));
        self::assertSame(19990.0, AwbService::codAmount(19990.0, 'HUF'));
        self::assertSame(19990.0, AwbService::codAmount('19990', 'HUF'));
        self::assertSame(19990.0, AwbService::codAmount(' 19990.00 ', 'huf'));
        self::assertSame(49.9, AwbService::codAmount(49.9, 'RON'));
        self::assertSame(49.99, AwbService::codAmount('49.99', 'RON'));
        self::assertSame(12.5, AwbService::codAmount('12.50', 'BGN'));
        self::assertSame(999999999.0, AwbService::codAmount(999999999, 'HUF'));
    }

    /**
     * @return iterable<string, array{int|float|string|null, string}>
     */
    public static function invalid(): iterable
    {
        yield 'missing' => [null, 'RON'];
        yield 'empty' => ['', 'RON'];
        yield 'zero' => [0, 'RON'];
        yield 'negative' => [-10, 'RON'];
        yield 'negative string' => ['-10', 'RON'];
        yield 'NAN' => [NAN, 'RON'];
        yield 'INF' => [INF, 'RON'];
        yield 'too large' => [1000000000, 'RON'];
        yield 'fractional forints' => [19990.5, 'HUF'];
        yield 'fractional forint string' => ['19990.50', 'HUF'];
        yield 'almost whole forints' => [1.0000001, 'HUF'];
        yield 'three decimals' => [49.999, 'RON'];
        yield 'three decimal string' => ['49.999', 'RON'];
        yield 'float noise' => [0.1 + 0.2, 'RON'];
        yield 'exponent' => ['1e3', 'RON'];
        yield 'comma decimal' => ['49,99', 'RON'];
        yield 'text' => ['abc', 'RON'];
    }

    #[DataProvider('invalid')]
    public function test_invalid_amounts_are_refused_not_rounded(int|float|string|null $cod, string $currency): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Confirm the cash on delivery amount.');

        AwbService::codAmount($cod, $currency);
    }
}
