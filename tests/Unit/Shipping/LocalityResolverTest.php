<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Dto\Locality;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Shipping\LocalityNotFoundException;
use AppForge\EmagWooCommerce\Shipping\LocalityResolver;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class LocalityResolverTest extends TestCase
{
    private function account(): Account
    {
        return new Account(
            id: 1,
            name: 'acc',
            platform: Platform::RO,
            username: 'u',
            password: 'p',
            isActive: true,
            defaultVatId: null,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
            updatedAt: new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
        );
    }

    /**
     * @param list<Locality> $rows
     */
    private function resolverFor(array $rows): LocalityResolver
    {
        $client = new class($rows) extends LocalityClient {
            /** @param list<Locality> $rows */
            public function __construct(private readonly array $rows)
            {
            }
            public function read(Account $account, ?string $country_code = null, int $page = 1, int $per_page = 4000, ?string $zipcode = null): array
            {
                return $this->rows;
            }
        };
        return new LocalityResolver($client);
    }

    public function test_resolves_by_zipcode_exact_match(): void
    {
        $resolver = $this->resolverFor([
            new Locality(10, 'Bucharest', 'RO', null, '010101'),
            new Locality(20, 'Cluj', 'RO', null, '400001'),
        ]);

        self::assertSame(20, $resolver->resolve($this->account(), 'Cluj', '400001'));
    }

    public function test_falls_back_to_city_case_insensitive(): void
    {
        $resolver = $this->resolverFor([
            new Locality(10, 'Bucuresti', 'RO', null, '010101'),
            new Locality(20, 'Cluj-Napoca', 'RO', null, '400001'),
        ]);

        self::assertSame(20, $resolver->resolve($this->account(), 'cluj-napoca', ''));
    }

    public function test_throws_when_both_address_fields_empty(): void
    {
        $resolver = $this->resolverFor([]);
        $this->expectException(LocalityNotFoundException::class);
        $resolver->resolve($this->account(), '', '');
    }

    public function test_throws_when_no_row_matches(): void
    {
        $resolver = $this->resolverFor([
            new Locality(10, 'Bucharest', 'RO', null, '010101'),
        ]);

        $caught = null;
        try {
            $resolver->resolve($this->account(), 'Atlantis', '99999');
        } catch (LocalityNotFoundException $e) {
            $caught = $e;
        }
        self::assertInstanceOf(LocalityNotFoundException::class, $caught);
        self::assertSame('Atlantis', $caught->city());
        self::assertSame('99999', $caught->zipcode());
    }
}
