<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Facades\Modules;
use Pharaonic\Laravel\Modulator\Tests\Concerns\PoolSelectionHelpers;
use Pharaonic\Laravel\Modulator\Tests\Fixtures\TenantPool;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

uses(TestCase::class, PoolSelectionHelpers::class);

test('a package module is discovered without registering its own provider', function () {
    $this->package('crm');
    $this->writeProvider('vendor/acme/crm/modules/Crm', 'Modules\\Crm', 'Crm');
    $this->write('vendor/acme/crm/modules/Crm/app/Contact.php', '<?php namespace Modules\\Crm; class Contact {}');

    $this->reload();

    $crm = Modules::find('Crm');
    $this->assertSame('acme/crm', $crm->pool());
    $this->assertSame('acme/crm', $crm->package());
    $this->assertTrue(class_exists('Modules\\Crm\\Contact'));
    $this->assertTrue($this->app->make('Modules\\Crm.booted'));

    $this->reload(['disabled' => ['Crm']]);

    $this->assertFalse($this->app->bound('Modules\\Crm.registered'), 'Disabling a package module keeps its provider out.');
});

test('a package may provide several and nested modules', function () {
    $this->package('suite');
    $this->directory('vendor/acme/suite/modules/Hr/app');
    $this->directory('vendor/acme/suite/modules/Hr/Modules/Payroll/app');
    $this->directory('vendor/acme/suite/modules/Office/Docs/app');

    $this->reload();

    $this->assertSame(['Hr', 'Hr/Payroll', 'Office/Docs'], array_keys(Modules::all()));
    $this->assertSame('Hr', Modules::find('Hr/Payroll')->parent());
});

test('the local copy shadows the package and a disabled local copy does not fall back', function () {
    $this->package('desk');
    $this->writeProvider('vendor/acme/desk/modules/Desk', 'Modules\\Desk', 'Desk');
    $this->directory('Modules/Desk/app');

    $this->reload();

    $this->assertSame('local', Modules::find('Desk')->pool());
    $this->assertCount(2, $this->registry()->sources('Desk'));
    $this->assertFalse($this->app->bound('Modules\\Desk.registered'));

    $this->reload(['disabled' => ['Desk']]);

    $this->assertSame('local', Modules::find('Desk')->pool());
    $this->assertSame([], Modules::enabled());
    $this->assertFalse($this->app->bound('Modules\\Desk.registered'));
});

test('a child can come from another pool than its parent', function () {
    $this->package('mall');
    $this->write('vendor/acme/mall/modules/Mall/app/Shopfront.php', '<?php namespace Modules\\Mall; class Shopfront {}');
    $this->write('vendor/acme/mall/modules/Mall/Modules/Orders/app/Order.php', '<?php namespace Modules\\Mall\\Orders; class Order { const FROM = "package"; }');
    $this->write('vendor/acme/mall/modules/Mall/Modules/Reviews/app/Review.php', '<?php namespace Modules\\Mall\\Reviews; class Review {}');
    $this->write('Modules/Mall/Modules/Orders/app/Order.php', '<?php namespace Modules\\Mall\\Orders; class Order { const FROM = "local"; }');

    $this->reload();

    $this->assertSame('acme/mall', Modules::find('Mall')->pool());
    $this->assertSame('local', Modules::find('Mall/Orders')->pool());
    $this->assertSame('acme/mall', Modules::find('Mall/Reviews')->pool());
    $this->assertSame('Mall', Modules::find('Mall/Orders')->parent());
    $this->assertSame('local', constant('Modules\\Mall\\Orders\\Order::FROM'));
    $this->assertTrue(class_exists('Modules\\Mall\\Shopfront'));
    $this->assertTrue(class_exists('Modules\\Mall\\Reviews\\Review'));
});

test('equal priorities fail predictably', function () {
    $this->package('one', ['path' => 'modules', 'priority' => 60]);
    $this->package('two', ['path' => 'modules', 'priority' => 60]);
    $this->directory('vendor/acme/one/modules/Twin/app');
    $this->directory('vendor/acme/two/modules/Twin/app');

    $this->reload();

    $this->assertNull(Modules::find('Twin'));
    $this->assertStringContainsString('same priority (60) by pools [acme/one], [acme/two]', $this->registry()->diagnostics()[0]->message());
});

test('custom pool classes are supported', function () {
    TenantPool::$path = $this->directory('tenants');
    $this->write('tenants/Branding/app/Theme.php', '<?php namespace Tenant\\Modules\\Branding; class Theme {}');

    try {
        $this->reload(['pools' => ['local' => ['path' => $this->base.'/Modules', 'priority' => 100], 'tenant' => TenantPool::class]]);

        $this->assertSame('tenant', Modules::find('Branding')->pool());
        $this->assertTrue(class_exists('Tenant\\Modules\\Branding\\Theme'));
    } finally {
        TenantPool::$path = null;
    }
});
