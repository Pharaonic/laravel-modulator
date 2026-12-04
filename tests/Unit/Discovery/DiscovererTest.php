<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\DirectoryPool;
use Pharaonic\Laravel\Modulator\Discovery\Discoverer;
use Pharaonic\Laravel\Modulator\Tests\Concerns\DiscovererHelpers;
use Pharaonic\Laravel\Modulator\Tests\Unit\FilesystemTestCase;

uses(FilesystemTestCase::class, DiscovererHelpers::class);

test('a directory with app is a module and needs no manifest', function () {
    $this->directory('Modules/Shop/app');

    $sources = $this->discover($this->pool());

    $this->assertSame(['Shop'], array_keys($sources));
    $this->assertSame('Modules\\Shop', $sources['Shop']->namespace);
    $this->assertSame(realpath($this->base.'/Modules/Shop'), $sources['Shop']->path);
    $this->assertSame(realpath($this->base.'/Modules/Shop').DIRECTORY_SEPARATOR.'app', $sources['Shop']->classPath());
});

test('groups and child modules map to namespaces at every depth', function () {
    $this->directory('Modules/Commerce/Catalog/app');                       // group Commerce, module Commerce/Catalog
    $this->directory('Modules/Commerce/Checkout/app');                      // module Commerce/Checkout
    $this->directory('Modules/Commerce/Checkout/Modules/Payments/app');     // child of Checkout
    $this->directory('Modules/Commerce/Checkout/Modules/Payments/Modules/Stripe/app');
    $this->directory('Modules/Commerce/Checkout/Modules/Wallets/Paypal/app'); // group inside a module's Modules/
    $this->directory('Modules/Commerce/Checkout/resources/views');          // not traversed: inside a module

    $sources = $this->discover($this->pool());

    $this->assertSame([
        'Commerce/Catalog',
        'Commerce/Checkout',
        'Commerce/Checkout/Payments',
        'Commerce/Checkout/Payments/Stripe',
        'Commerce/Checkout/Wallets/Paypal',
    ], array_keys($sources));
    $this->assertArrayNotHasKey('Commerce', $sources);
    $this->assertSame('Modules\\Commerce\\Checkout\\Payments\\Stripe', $sources['Commerce/Checkout/Payments/Stripe']->namespace);
    $this->assertSame('Modules\\Commerce\\Checkout\\Wallets\\Paypal', $sources['Commerce/Checkout/Wallets/Paypal']->namespace);
});

test('the same identity twice in one pool is an error', function () {
    $this->directory('Modules/Commerce/Checkout/app');
    $this->directory('Modules/Commerce/Modules/Checkout/app');

    $result = (new Discoverer)->discover([$this->pool()]);

    $this->assertCount(1, $result['sources']);
    $this->assertStringContainsString('exists twice in pool [local]', $result['diagnostics'][0]->message());
});

test('invalid directory names are reported only when they look like modules', function () {
    $this->directory('Modules/shop/app');
    $this->directory('Modules/node_modules/something');
    $this->directory('Modules/.git/app');

    $result = (new Discoverer)->discover([$this->pool()]);

    $this->assertSame([], $result['sources']);
    $this->assertCount(1, $result['diagnostics']);
    $this->assertStringContainsString('[shop] is not a valid identity segment', $result['diagnostics'][0]->message());
});

test('module definitions declare dependencies and exposed namespaces', function () {
    $this->write('Modules/Orders/app/.keep');
    $this->write('Modules/Orders/module.php', "<?php return ['dependencies' => ['Catalog', 'Commerce/Checkout'], 'exposes' => ['Contracts', 'Events\\\\Public']];");
    $this->write('Modules/Broken/app/.keep');
    $this->write('Modules/Broken/module.php', "<?php return ['dependencies' => ['../x', 'Broken'], 'extra' => true];");

    $result = (new Discoverer)->discover([$this->pool()]);
    $sources = [];

    foreach ($result['sources'] as $source) {
        $sources[$source->id] = $source;
    }

    $this->assertSame(['Catalog', 'Commerce/Checkout'], $sources['Orders']->dependencies);
    $this->assertSame(['Contracts', 'Events\\Public'], $sources['Orders']->exposes);
    $this->assertSame([], $sources['Broken']->dependencies);

    $messages = array_map(static function ($diagnostic): string {
        return $diagnostic->message();
    }, $result['diagnostics']);

    $this->assertCount(3, $messages);
    $this->assertStringContainsString('Unknown key [extra]', $messages[0]);
    $this->assertStringContainsString('Invalid entry [../x]', $messages[1]);
    $this->assertStringContainsString('Invalid entry [Broken]', $messages[2]);
});

test('legacy pools use the 1x providers rule', function () {
    $this->directory('app/Modules/Shop/Providers');
    $this->directory('app/Modules/Blog/Posts/Providers');
    $this->write('app/Modules/ServiceProvider.php', '<?php');

    $sources = $this->discover($this->pool('app', 'App\\Modules', true, 'app/Modules'));

    $this->assertSame(['Blog/Posts', 'Shop'], array_keys($sources));
    $this->assertTrue($sources['Shop']->legacy);
    $this->assertSame('App\\Modules\\Blog\\Posts', $sources['Blog/Posts']->namespace);
    $this->assertSame([], $sources['Shop']->prefixes());
    $this->assertSame($sources['Shop']->path, $sources['Shop']->classPath());
});

test('symlink loops and missing pools are harmless', function () {
    $this->directory('Modules/Group');

    if (! @symlink($this->base.'/Modules', $this->base.'/Modules/Group/Loop')) {
        $this->markTestSkipped('Symlinks are not available.');
    }

    $result = (new Discoverer)->discover([$this->pool(), new DirectoryPool('missing', $this->base.'/nowhere')]);

    $this->assertSame([], $result['sources']);
    $this->assertContains($this->base.'/nowhere', $result['watch']);
});

test('discovery order never depends on the filesystem', function () {
    foreach (['Zeta', 'Alpha', 'Mid'] as $name) {
        $this->directory('Modules/'.$name.'/app');
    }

    $this->assertSame(['Alpha', 'Mid', 'Zeta'], array_keys($this->discover($this->pool())));
});
