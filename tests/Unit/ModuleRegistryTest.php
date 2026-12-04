<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Discovery\Source;
use Pharaonic\Laravel\Modulator\ModuleRegistry;
use Pharaonic\Laravel\Modulator\Tests\Concerns\ModuleRegistryHelpers;

uses(ModuleRegistryHelpers::class);

test('every module is enabled unless disabled', function () {
    $registry = new ModuleRegistry([$this->source('Shop'), $this->source('Blog')]);

    $this->assertSame(['Blog', 'Shop'], array_keys($registry->all()));
    $this->assertSame(['Blog', 'Shop'], array_keys($registry->enabled()));
    $this->assertTrue($registry->find('Shop')->isEnabled());
    $this->assertNull($registry->find('Shop')->disabledReason());
    $this->assertNull($registry->find('Missing'));
});

test('the highest priority source wins and others are shadowed', function () {
    $registry = new ModuleRegistry([
        $this->source('Shop', 'acme/shop', 50, [], 'acme/shop'),
        $this->source('Shop', 'local', 100),
    ]);

    $this->assertSame('local', $registry->find('Shop')->pool());
    $this->assertSame(['local', 'acme/shop'], array_map(static function (Source $source): string {
        return $source->pool;
    }, $registry->sources('Shop')));
    $this->assertSame([], $this->errors($registry));
});

test('equal priorities are a collision whatever the order', function () {
    foreach ([['a', 'b'], ['b', 'a']] as [$first, $second]) {
        $registry = new ModuleRegistry([$this->source('Shop', $first, 100), $this->source('Shop', $second, 100)]);

        $this->assertNull($registry->find('Shop'));
        $this->assertStringContainsString('same priority (100) by pools [a], [b]', $this->errors($registry)[0]);
    }
});

test('a disabled winner never falls back to a shadowed source', function () {
    $registry = new ModuleRegistry([
        $this->source('Shop', 'acme/shop', 50, [], 'acme/shop'),
        $this->source('Shop', 'local', 100),
    ], ['Shop']);

    $this->assertSame('local', $registry->find('Shop')->pool());
    $this->assertFalse($registry->find('Shop')->isEnabled());
    $this->assertSame([], $registry->enabled());
    $this->assertTrue($registry->isDisabledInConfig('Shop'));
});

test('a disabled parent disables its children without touching their state', function () {
    $registry = new ModuleRegistry([
        $this->source('Commerce'),
        $this->source('Commerce/Checkout'),
        $this->source('Commerce/Checkout/Payments'),
    ], ['Commerce']);

    $this->assertSame('Commerce', $registry->find('Commerce/Checkout')->parent());
    $this->assertSame(['Commerce/Checkout'], $registry->find('Commerce')->children());
    $this->assertFalse($registry->find('Commerce/Checkout/Payments')->isEnabled());
    $this->assertSame('Disabled because its parent [Commerce/Checkout] is disabled.', $registry->find('Commerce/Checkout/Payments')->disabledReason());
    $this->assertFalse($registry->isDisabledInConfig('Commerce/Checkout'));
});

test('a namespace group is not a parent', function () {
    // "Commerce" has no source: it is only a group.
    $registry = new ModuleRegistry([$this->source('Commerce/Checkout')], ['Commerce']);

    $this->assertNull($registry->find('Commerce'));
    $this->assertNull($registry->find('Commerce/Checkout')->parent());
    $this->assertTrue($registry->find('Commerce/Checkout')->isEnabled());
});

test('missing and disabled dependencies block activation', function () {
    $registry = new ModuleRegistry([
        $this->source('Orders', 'local', 100, ['Catalog']),
        $this->source('Reports', 'local', 100, ['Analytics']),
        $this->source('Analytics'),
    ], ['Analytics']);

    $this->assertSame('Disabled because its dependency [Catalog] is missing.', $registry->find('Orders')->disabledReason());
    $this->assertSame('Disabled because its dependency [Analytics] is disabled.', $registry->find('Reports')->disabledReason());
    $this->assertSame(['Module [Orders] is not enabled. Disabled because its dependency [Catalog] is missing.'], $this->errors($registry));
});

test('dependency cycles disable every member', function () {
    $registry = new ModuleRegistry([
        $this->source('A', 'local', 100, ['B']),
        $this->source('B', 'local', 100, ['C']),
        $this->source('C', 'local', 100, ['A']),
        $this->source('D', 'local', 100, ['A']),
    ]);

    foreach (['A', 'B', 'C'] as $id) {
        $this->assertFalse($registry->find($id)->isEnabled());
        $this->assertStringContainsString('requirement cycle between [A], [B], [C]', (string) $registry->find($id)->disabledReason());
    }

    $this->assertSame('Disabled because its dependency [A] is disabled.', $registry->find('D')->disabledReason());
});

test('a parent depending on its child is a cycle', function () {
    $registry = new ModuleRegistry([
        $this->source('Shop', 'local', 100, ['Shop/Orders']),
        $this->source('Shop/Orders'),
    ]);

    $this->assertFalse($registry->find('Shop')->isEnabled());
    $this->assertFalse($registry->find('Shop/Orders')->isEnabled());
});

test('enabled modules come in dependency order', function () {
    $registry = new ModuleRegistry([
        $this->source('Alpha', 'local', 100, ['Zulu']),
        $this->source('Zulu'),
        $this->source('Zulu/Child'),
    ]);

    $this->assertSame(['Zulu', 'Alpha', 'Zulu/Child'], array_keys($registry->enabled()));
});

test('identities differing by case are rejected', function () {
    $registry = new ModuleRegistry([$this->source('ShopX'), $this->source('Shopx', 'other')]);

    $this->assertSame([], $registry->all());
    $this->assertStringContainsString('differ only by case', $this->errors($registry)[0]);
});

test('invalid and unknown disabled entries are reported', function () {
    $registry = new ModuleRegistry([$this->source('Shop')], ['../etc', 'Ghost', 42]);

    $this->assertTrue($registry->find('Shop')->isEnabled());
    $this->assertCount(2, $this->errors($registry));
    $this->assertStringContainsString('[Ghost], which is not a discovered module', $registry->diagnostics()[1]->message());
});

test('a child cannot be named after a reserved parent namespace', function () {
    $registry = new ModuleRegistry([$this->source('Shop'), $this->source('Shop/Database')]);

    $this->assertStringContainsString('cannot be named [Database]', $this->errors($registry)[0]);
});

test('explain follows the chain down to the cause', function () {
    $registry = new ModuleRegistry([
        $this->source('Catalog'),
        $this->source('Shop', 'local', 100, ['Catalog']),
        $this->source('Shop/Orders'),
    ], ['Catalog']);

    $this->assertSame([
        ['module' => 'Shop/Orders', 'reason' => 'Disabled because its parent [Shop] is disabled.'],
        ['module' => 'Shop', 'reason' => 'Disabled because its dependency [Catalog] is disabled.'],
        ['module' => 'Catalog', 'reason' => 'Disabled in configuration (pharaonic.modulator.disabled).'],
    ], $registry->explain('Shop/Orders'));
    $this->assertSame([], (new ModuleRegistry([$this->source('Catalog')]))->explain('Catalog'));
});

test('dependents are transitive and exclude children', function () {
    $registry = new ModuleRegistry([
        $this->source('Catalog'),
        $this->source('Catalog/Search'),
        $this->source('Shop', 'local', 100, ['Catalog']),
        $this->source('Checkout', 'local', 100, ['Shop']),
        $this->source('Blog'),
    ], ['Blog', 'Shop']);

    $this->assertSame(['Checkout', 'Shop'], $registry->dependents('Catalog'));
    $this->assertSame([], $registry->dependents('Blog'));
    $this->assertSame(['Blog', 'Shop'], $registry->configuredDisabled());
});
