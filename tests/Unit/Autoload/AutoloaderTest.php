<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Autoload\Autoloader;
use Pharaonic\Laravel\Modulator\Discovery\Source;
use Pharaonic\Laravel\Modulator\Tests\Concerns\AutoloaderHelpers;
use Pharaonic\Laravel\Modulator\Tests\Unit\FilesystemTestCase;

uses(FilesystemTestCase::class, AutoloaderHelpers::class);

test('composer mappings inside the selected source are fine', function () {
    $local = new Source('Shop', 'local', 100, $this->directory('Modules/Shop'), 'Modules\\Shop');
    $this->composer(
        ['Modules\\Shop\\Models\\Product' => $this->base.'/Modules/Shop/app/Models/Product.php', 'App\\User' => $this->base.'/app/User.php'],
        ['Modules\\' => [$this->base.'/Modules'], 'App\\' => [$this->base.'/app']]
    );

    $this->assertSame([], (new Autoloader($this->base.'/vendor'))->conflicts([$local], []));
});

test('package mappings of a shadowed module are conflicts', function () {
    $local = new Source('Shop', 'local', 100, $this->directory('Modules/Shop'), 'Modules\\Shop');
    $package = new Source('Shop', 'acme/shop', 50, $this->directory('vendor/acme/shop/modules/Shop'), 'Modules\\Shop', 'acme/shop');
    $this->composer(
        ['Modules\\Shop\\Models\\Product' => $this->base.'/vendor/acme/shop/modules/Shop/app/Models/Product.php'],
        ['Modules\\Shop\\' => [$this->base.'/vendor/acme/shop/modules/Shop/app'], 'Modules\\' => [$this->base.'/vendor/acme/shop/modules']]
    );

    $conflicts = (new Autoloader($this->base.'/vendor'))->conflicts([$local], [$package]);

    $this->assertCount(2, $conflicts);
    $this->assertTrue($conflicts[0]->isError());
    $this->assertStringContainsString('Composer maps [Modules\\Shop\\Models\\Product]', $conflicts[0]->message());
    $this->assertStringContainsString('Composer maps the namespace [Modules\\Shop\\]', $conflicts[1]->message());
});

test('a broader prefix reaching another module copy is a warning', function () {
    $local = new Source('Shop', 'local', 100, $this->directory('Modules/Shop'), 'Modules\\Shop');
    $this->directory('legacy/Shop');
    $this->composer([], ['Modules\\' => [$this->base.'/legacy']]);

    $conflicts = (new Autoloader($this->base.'/vendor'))->conflicts([$local], []);

    $this->assertCount(1, $conflicts);
    $this->assertFalse($conflicts[0]->isError());
});

test('child modules own their namespace', function () {
    $parent = new Source('Shop', 'acme/shop', 50, $this->directory('vendor/acme/shop/modules/Shop'), 'Modules\\Shop', 'acme/shop');
    $child = new Source('Shop/Orders', 'local', 100, $this->directory('Modules/Shop/Modules/Orders'), 'Modules\\Shop\\Orders');
    $this->composer(['Modules\\Shop\\Orders\\Order' => $this->base.'/vendor/acme/shop/modules/Shop/Modules/Orders/app/Order.php'], []);

    $conflicts = (new Autoloader($this->base.'/vendor'))->conflicts([$parent, $child], []);

    $this->assertCount(1, $conflicts);
    $this->assertSame('Shop/Orders', $conflicts[0]->module);
});
