<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Autoload\FactoryResolver;

test('module models use the module factories namespace', function () {
    $namespaces = ['Modules\\Shop' => false, 'Modules\\Shop\\Orders' => false];

    $this->assertSame('Modules\\Shop\\Database\\Factories\\ProductFactory', FactoryResolver::resolve('Modules\\Shop\\Models\\Product', $namespaces, 'App\\', 'Database\\Factories\\'));
    $this->assertSame('Modules\\Shop\\Database\\Factories\\Catalog\\ItemFactory', FactoryResolver::resolve('Modules\\Shop\\Models\\Catalog\\Item', $namespaces, 'App\\', 'Database\\Factories\\'));
    $this->assertSame('Modules\\Shop\\Orders\\Database\\Factories\\OrderFactory', FactoryResolver::resolve('Modules\\Shop\\Orders\\Models\\Order', $namespaces, 'App\\', 'Database\\Factories\\'));
});

test('legacy module models use the 1x factory namespace', function () {
    $namespaces = ['App\\Modules\\Blog' => true, 'App\\Modules\\Blog\\Posts' => true];

    $this->assertSame('App\\Modules\\Blog\\database\\factories\\PostFactory', FactoryResolver::resolve('App\\Modules\\Blog\\Models\\Post', $namespaces, 'App\\', 'Database\\Factories\\'));
    $this->assertSame('App\\Modules\\Blog\\Posts\\database\\factories\\CommentFactory', FactoryResolver::resolve('App\\Modules\\Blog\\Posts\\Models\\Comment', $namespaces, 'App\\', 'Database\\Factories\\'));
});

// Regression: 1.x sent these models back to Factory::resolveFactoryName(),
// which called the same resolver again until the stack overflowed.
test('other models resolve like laravel without recursion', function () {
    $namespaces = ['App\\Modules\\Blog' => true, 'Modules\\Shop' => false];

    $this->assertSame('Database\\Factories\\UserFactory', FactoryResolver::resolve('App\\Models\\User', $namespaces, 'App\\', 'Database\\Factories\\'));
    $this->assertSame('Database\\Factories\\TeamFactory', FactoryResolver::resolve('App\\Team', $namespaces, 'App\\', 'Database\\Factories\\'));
    $this->assertSame('Database\\Factories\\Vendor\\ThingFactory', FactoryResolver::resolve('Vendor\\Thing', $namespaces, 'App\\', 'Database\\Factories\\'));
});
