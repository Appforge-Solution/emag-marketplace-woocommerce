<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Container;

use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Container\NotFoundException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ContainerTest extends TestCase
{
    public function test_binds_and_resolves_factory(): void
    {
        $c = new Container();
        $c->bind('foo', static fn(): string => 'bar');

        self::assertSame('bar', $c->get('foo'));
    }

    public function test_factory_is_called_every_time(): void
    {
        $c = new Container();
        $count = 0;
        $c->bind('counter', static function () use (&$count): int {
            return ++$count;
        });

        self::assertSame(1, $c->get('counter'));
        self::assertSame(2, $c->get('counter'));
    }

    public function test_singleton_returns_same_instance(): void
    {
        $c = new Container();
        $c->singleton(stdClass::class, static fn(): stdClass => new stdClass());

        self::assertSame($c->get(stdClass::class), $c->get(stdClass::class));
    }

    public function test_instance_is_stored_as_is(): void
    {
        $c = new Container();
        $obj = new stdClass();
        $c->instance('obj', $obj);

        self::assertSame($obj, $c->get('obj'));
    }

    public function test_has_reports_bindings(): void
    {
        $c = new Container();
        $c->bind('x', static fn(): int => 1);

        self::assertTrue($c->has('x'));
        self::assertFalse($c->has('y'));
    }

    public function test_missing_binding_throws(): void
    {
        $c = new Container();
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('missing.service');
        $c->get('missing.service');
    }

    public function test_factory_receives_container(): void
    {
        $c = new Container();
        $c->instance('dep', 'hello');
        $c->bind('composed', static fn(Container $c): string => $c->get('dep') . ' world');

        self::assertSame('hello world', $c->get('composed'));
    }
}
