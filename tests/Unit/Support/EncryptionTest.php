<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Support;

use AppForge\EmagWooCommerce\Exceptions\ConfigurationException;
use AppForge\EmagWooCommerce\Support\Encryption;
use PHPUnit\Framework\TestCase;

final class EncryptionTest extends TestCase
{
    public function test_roundtrip(): void
    {
        $enc = new Encryption(str_repeat('k', 32));
        $cipher = $enc->encrypt('secret-password-123');

        self::assertNotSame('secret-password-123', $cipher);
        self::assertSame('secret-password-123', $enc->decrypt($cipher));
    }

    public function test_ciphertext_varies_due_to_iv(): void
    {
        $enc = new Encryption(str_repeat('k', 32));
        self::assertNotSame($enc->encrypt('same'), $enc->encrypt('same'));
    }

    public function test_tampered_ciphertext_fails(): void
    {
        $enc = new Encryption(str_repeat('k', 32));
        $cipher = $enc->encrypt('hello');
        $tampered = substr($cipher, 0, -4) . 'XXXX';

        $this->expectException(ConfigurationException::class);
        $enc->decrypt($tampered);
    }

    public function test_key_must_be_32_bytes(): void
    {
        $this->expectException(ConfigurationException::class);
        new Encryption('too-short');
    }
}
