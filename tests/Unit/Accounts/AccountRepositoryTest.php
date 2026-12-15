<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Accounts;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Support\Encryption;
use Brain\Monkey;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use wpdb;

/**
 * Unit tests focused on the encrypt-on-write / decrypt-on-read behavior.
 *
 * Integration tests exercise the full CRUD round-trip against a real wpdb.
 */
final class AccountRepositoryTest extends TestCase
{
    private Encryption $encryption;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $this->encryption = new Encryption(str_repeat('k', 32));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_create_encrypts_password_before_insert(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->insert_id = 123;

        $repo = new AccountRepository($wpdb, $this->encryption);

        $account = new Account(
            null,
            'Test',
            Platform::RO,
            'seller',
            'plaintext-secret',
            true,
            7,
            2,
            'ro_RO',
            'Europe/Bucharest',
            null,
            null,
        );

        $id = $repo->create($account);

        self::assertSame(123, $id);
        self::assertCount(1, $wpdb->insertCalls);
        $data = $wpdb->insertCalls[0]['data'];
        self::assertArrayHasKey('password_encrypted', $data);
        self::assertNotSame('plaintext-secret', $data['password_encrypted']);
        self::assertSame('plaintext-secret', $this->encryption->decrypt($data['password_encrypted']));
        self::assertArrayNotHasKey('password', $data);
    }

    public function test_update_encrypts_password_before_update(): void
    {
        $wpdb = new RecordingWpdb();

        $repo = new AccountRepository($wpdb, $this->encryption);

        $account = (new Account(
            null,
            'Test',
            Platform::RO,
            'seller',
            'new-password',
            true,
            null,
            1,
            null,
            'UTC',
            new DateTimeImmutable('2026-01-01 00:00:00'),
            null,
        ))->withId(9);

        $repo->update($account);

        self::assertCount(1, $wpdb->updateCalls);
        $data = $wpdb->updateCalls[0]['data'];
        self::assertArrayHasKey('password_encrypted', $data);
        self::assertSame('new-password', $this->encryption->decrypt($data['password_encrypted']));
        self::assertSame(array('id' => 9), $wpdb->updateCalls[0]['where']);
    }

    public function test_update_without_password_omits_password_column(): void
    {
        $wpdb = new RecordingWpdb();

        $repo = new AccountRepository($wpdb, $this->encryption);

        $account = (new Account(
            null,
            'Test',
            Platform::RO,
            'seller',
            '',
            true,
            null,
            1,
            null,
            'UTC',
            null,
            null,
        ))->withId(9);

        $repo->updateWithoutPassword($account);

        self::assertCount(1, $wpdb->updateCalls);
        $data = $wpdb->updateCalls[0]['data'];
        self::assertArrayNotHasKey('password_encrypted', $data);
        self::assertSame('seller', $data['username']);
    }

    public function test_find_decrypts_stored_password(): void
    {
        $encrypted = $this->encryption->encrypt('roundtrip-secret');
        $wpdb      = new RecordingWpdb();
        $wpdb->nextRow = array(
            'id'                    => '42',
            'name'                  => 'Roundtrip',
            'platform'              => 'emag_ro',
            'username'              => 'seller',
            'password_encrypted'    => $encrypted,
            'is_active'             => '1',
            'default_vat_id'        => '7',
            'default_handling_time' => '2',
            'source_language'       => 'ro_RO',
            'timezone'              => 'Europe/Bucharest',
            'created_at'            => '2026-04-23 10:00:00',
            'updated_at'            => '2026-04-23 11:00:00',
        );

        $repo    = new AccountRepository($wpdb, $this->encryption);
        $account = $repo->find(42);

        self::assertNotNull($account);
        self::assertSame(42, $account->id);
        self::assertSame('Roundtrip', $account->name);
        self::assertSame(Platform::RO, $account->platform);
        self::assertSame('seller', $account->username);
        self::assertSame('roundtrip-secret', $account->password);
        self::assertTrue($account->isActive);
        self::assertSame(7, $account->defaultVatId);
        self::assertSame(2, $account->defaultHandlingTime);
        self::assertSame('ro_RO', $account->sourceLanguage);
        self::assertSame('Europe/Bucharest', $account->timezone);
    }

    public function test_find_returns_null_when_row_absent(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = null;

        $repo = new AccountRepository($wpdb, $this->encryption);

        self::assertNull($repo->find(999));
    }

    public function test_delete_invokes_wpdb_delete_with_id(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new AccountRepository($wpdb, $this->encryption);

        $repo->delete(42);

        self::assertCount(1, $wpdb->deleteCalls);
        self::assertSame(array('id' => 42), $wpdb->deleteCalls[0]['where']);
    }

    public function test_all_active_hydrates_multiple_rows(): void
    {
        $encrypted = $this->encryption->encrypt('pwd');
        $wpdb      = new RecordingWpdb();
        $wpdb->nextResults = array(
            array(
                'id'                    => '1',
                'name'                  => 'A',
                'platform'              => 'emag_ro',
                'username'              => 'a',
                'password_encrypted'    => $encrypted,
                'is_active'             => '1',
                'default_vat_id'        => null,
                'default_handling_time' => '1',
                'source_language'       => null,
                'timezone'              => 'UTC',
                'created_at'            => '2026-04-23 10:00:00',
                'updated_at'            => '2026-04-23 10:00:00',
            ),
            array(
                'id'                    => '2',
                'name'                  => 'B',
                'platform'              => 'emag_hu',
                'username'              => 'b',
                'password_encrypted'    => $encrypted,
                'is_active'             => '1',
                'default_vat_id'        => null,
                'default_handling_time' => '1',
                'source_language'       => null,
                'timezone'              => 'UTC',
                'created_at'            => '2026-04-23 10:00:00',
                'updated_at'            => '2026-04-23 10:00:00',
            ),
        );

        $repo     = new AccountRepository($wpdb, $this->encryption);
        $accounts = $repo->allActive();

        self::assertCount(2, $accounts);
        self::assertSame(Platform::RO, $accounts[0]->platform);
        self::assertSame(Platform::HU, $accounts[1]->platform);
        self::assertSame('pwd', $accounts[0]->password);
    }
}

/**
 * Test double that records insert/update/delete calls and returns canned rows.
 *
 * @internal
 */
final class RecordingWpdb extends wpdb
{
    /**
     * @var list<array{table:string, data:array<string,mixed>, format:array<int,string>|string}>
     */
    public array $insertCalls = [];

    /**
     * @var list<array{table:string, data:array<string,mixed>, where:array<string,mixed>}>
     */
    public array $updateCalls = [];

    /**
     * @var list<array{table:string, where:array<string,mixed>}>
     */
    public array $deleteCalls = [];

    /** @var array<string,mixed>|null */
    public ?array $nextRow = null;

    /** @var list<array<string,mixed>> */
    public array $nextResults = [];

    public function insert(string $table, array $data, array|string $format = array()): int|false
    {
        $this->insertCalls[] = ['table' => $table, 'data' => $data, 'format' => $format];
        return 1;
    }

    public function update(string $table, array $data, array $where, array|string $format = array(), array|string $where_format = array()): int|false
    {
        $this->updateCalls[] = ['table' => $table, 'data' => $data, 'where' => $where];
        return 1;
    }

    public function delete(string $table, array $where, array|string $where_format = array()): int|false
    {
        $this->deleteCalls[] = ['table' => $table, 'where' => $where];
        return 1;
    }

    public function prepare(string $query, ...$args): string
    {
        return $query;
    }

    public function get_row(string $query, string $output = 'OBJECT', int $y = 0): mixed
    {
        return $this->nextRow;
    }

    public function get_results(string $query, string $output = 'OBJECT'): array
    {
        return $this->nextResults;
    }
}
