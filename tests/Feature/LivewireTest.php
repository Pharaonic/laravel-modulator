<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Pharaonic\Laravel\Modulator\Facades\Modules;
use Pharaonic\Laravel\Modulator\Support\LivewireComponents;
use Pharaonic\Laravel\Modulator\Tests\Concerns\LivewireHelpers;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

uses(TestCase::class, LivewireHelpers::class);

test('module components are registered under the module slug', function () {
    $this->requiresPackage('Livewire\\Component', 'livewire/livewire');
    $this->livewireComponent('Modules/Shop', 'Modules\\Shop', 'Cart', 'shop cart');
    $this->livewireComponent('Modules/Shop', 'Modules\\Shop', 'Admin\\UserTable', 'user table');
    $this->livewireComponent('Modules/Shop/Modules/Orders', 'Modules\\Shop\\Orders', 'OrderList', 'order list');
    $this->write('Modules/Shop/app/Livewire/Base.php', '<?php namespace Modules\\Shop\\Livewire; abstract class Base extends \\Livewire\\Component {}');
    $this->write('Modules/Shop/app/Livewire/Helper.php', '<?php namespace Modules\\Shop\\Livewire; class Helper {}');
    $this->reload();

    $this->assertStringContainsString('shop cart', $this->render('<livewire:shop::cart />'));
    $this->assertStringContainsString('user table', $this->render("@livewire('shop::admin.user-table')"));
    $this->assertStringContainsString('order list', $this->render('<livewire:shop-orders::order-list />'));

    $this->assertSame('Modules\\Shop\\Livewire\\Cart', $this->registered('shop::cart'));

    if (! $this->livewire4()) {
        $this->assertNull($this->registered('shop::base'), 'An abstract class is not a component.');
        $this->assertNull($this->registered('shop::helper'), 'A class that is not a component is skipped.');
    }
});

test('components of a disabled module are not registered', function () {
    $this->requiresPackage('Livewire\\Component', 'livewire/livewire');
    $this->livewireComponent('Modules/Shop', 'Modules\\Shop', 'Cart', 'shop cart');
    $this->reload(['disabled' => ['Shop']]);

    $this->assertNull($this->registered('shop::cart'));
});

test('nothing is registered without livewire', function () {
    $this->directory('Modules/Shop/app');
    $this->reload();

    $app = new Application($this->base);
    LivewireComponents::register($app, Modules::find('Shop'), ['Modules\\Shop\\Livewire\\Cart']);

    $this->assertFalse($app->bound('livewire'));
});

test('the generator writes a registered component its view and its test', function () {
    $this->requiresPackage('Livewire\\Component', 'livewire/livewire');
    $this->directory('Modules/Shop/app');
    $this->reload();

    [$status, $output] = $this->command('module:make:livewire', ['module' => 'Shop', 'name' => 'Admin/StockTable', '--test' => true, '--phpunit' => true]);
    $this->assertSame(0, $status, $output);

    $class = (string) file_get_contents($this->base.'/Modules/Shop/app/Livewire/Admin/StockTable.php');
    $this->assertStringContainsString('namespace Modules\\Shop\\Livewire\\Admin;', $class);
    $this->assertStringContainsString("view('shop::livewire.admin.stock-table')", $class);
    $this->assertFileExists($this->base.'/Modules/Shop/resources/views/livewire/admin/stock-table.blade.php');

    $test = (string) file_get_contents($this->base.'/Modules/Shop/tests/Feature/Livewire/Admin/StockTableTest.php');
    $this->assertStringContainsString('namespace Modules\\Shop\\Tests\\Feature\\Livewire\\Admin;', $test);
    $this->assertStringContainsString('use Modules\\Shop\\Livewire\\Admin\\StockTable;', $test);
    $this->assertStringContainsString('Livewire::test(StockTable::class)', $test);

    $this->write('Modules/Shop/resources/views/livewire/admin/stock-table.blade.php', '<div>generated table</div>');
    $this->reload();
    $this->assertStringContainsString('generated table', $this->render('<livewire:shop::admin.stock-table />'));

    $this->write('vendor/bin/pest', '<?php');
    [$status, $output] = $this->command('module:make:livewire', ['module' => 'Shop', 'name' => 'Counter', '--inline' => true, '--pest' => true]);
    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString("<<<'blade'", (string) file_get_contents($this->base.'/Modules/Shop/app/Livewire/Counter.php'));
    $this->assertFileDoesNotExist($this->base.'/Modules/Shop/resources/views/livewire/counter.blade.php');
    $pest = (string) file_get_contents($this->base.'/Modules/Shop/tests/Feature/Livewire/CounterTest.php');
    $this->assertStringContainsString('uses(Tests\\TestCase::class);', $pest);
    $this->assertStringContainsString('Livewire::test(Counter::class)', $pest);
});

test('without livewire the generator refuses and writes nothing', function () {
    $this->withoutPackage('Livewire\\Component', 'livewire/livewire');
    $this->directory('Modules/Shop/app');
    $this->reload();

    [$status, $output] = $this->command('module:make:livewire', ['module' => 'Shop', 'name' => 'Cart']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('composer require livewire/livewire', $output);
    $this->assertFileDoesNotExist($this->base.'/Modules/Shop/app/Livewire/Cart.php');
});
