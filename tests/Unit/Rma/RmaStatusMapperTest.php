<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Rma\RmaStatus;
use AppForge\EmagWooCommerce\Rma\RmaStatusMapper;
use PHPUnit\Framework\TestCase;

final class RmaStatusMapperTest extends TestCase
{
    public function test_each_status_has_a_note(): void
    {
        $mapper = new RmaStatusMapper();
        foreach (RmaStatus::cases() as $status) {
            self::assertNotSame('', $mapper->toWcNote($status));
        }
    }

    public function test_allowed_transitions_from_new(): void
    {
        $mapper = new RmaStatusMapper();
        self::assertSame([RmaStatus::Approved, RmaStatus::Cancelled], $mapper->allowedTransitions(RmaStatus::New));
    }

    public function test_terminal_statuses(): void
    {
        $mapper = new RmaStatusMapper();
        self::assertTrue($mapper->isTerminal(RmaStatus::Cancelled));
        self::assertTrue($mapper->isTerminal(RmaStatus::Finalised));
        self::assertFalse($mapper->isTerminal(RmaStatus::New));
        self::assertFalse($mapper->isTerminal(RmaStatus::Received));
    }

    public function test_only_finalized_refunds_are_eligible(): void
    {
        $mapper = new RmaStatusMapper();
        self::assertFalse($mapper->shouldRefund(RmaStatus::Received));
        self::assertTrue($mapper->shouldRefund(RmaStatus::Finalised));
        self::assertFalse($mapper->shouldRefund(RmaStatus::New));
        self::assertFalse($mapper->shouldRefund(RmaStatus::Refused));
    }

    public function test_all_statuses_have_allowed_transitions_entry(): void
    {
        $mapper = new RmaStatusMapper();
        foreach (RmaStatus::cases() as $status) {
            $transitions = $mapper->allowedTransitions($status);
            foreach ($transitions as $next) {
                self::assertInstanceOf(RmaStatus::class, $next);
            }
        }
    }
}
