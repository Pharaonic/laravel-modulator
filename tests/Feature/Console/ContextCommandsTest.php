<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Tests\Concerns\ContextCommandsHelpers;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

uses(TestCase::class, ContextCommandsHelpers::class);

beforeEach(function () {
    $this->ci = getenv('CI');
    putenv('CI');

    $this->directory('Modules/Shop/app');
    $this->directory('Modules/Shop/Modules/Products/app');
    $this->directory('Modules/Blog/app');
    $this->reload();
});

afterEach(function () {
    putenv($this->ci === false ? 'CI' : 'CI='.$this->ci);
});

test('the selection persists and is used when the module is left out', function () {
    $this->assertSame(0, $this->command('module:use', ['module' => 'Shop/Products'])[0]);

    $this->reload();

    [$status, $output] = $this->command('module:current');
    $this->assertSame(0, $status);
    $this->assertStringContainsString('Shop/Products', $output);

    [$status, $output] = $this->command('module:make:model', ['module' => 'Product'], true);
    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString('selected with module:use', $output);
    $this->assertFileExists($this->base.'/Modules/Shop/Modules/Products/app/Models/Product.php');
});

test('an explicit module wins and does not change the selection', function () {
    $this->command('module:use', ['module' => 'Shop']);

    [$status] = $this->command('module:make:model', ['module' => 'Blog', 'name' => 'Post'], true);

    $this->assertSame(0, $status);
    $this->assertFileExists($this->base.'/Modules/Blog/app/Models/Post.php');
    $this->assertStringContainsString('Shop', $this->command('module:current')[1]);
});

test('non interactive consoles and ci ignore the selection', function () {
    $this->command('module:use', ['module' => 'Shop']);

    [$status, $output] = $this->command('module:make:model', ['module' => 'Product']);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('Give the module identity', $output);

    putenv('CI=true');
    [$status] = $this->command('module:make:model', ['module' => 'Product'], true);
    $this->assertSame(1, $status);

    $this->assertFileDoesNotExist($this->base.'/Modules/Shop/app/Models/Product.php');
});

test('a selection that no longer exists is reported', function () {
    $this->command('module:use', ['module' => 'Blog']);
    (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($this->base.'/Modules/Blog');
    $this->reload();

    [$status, $output] = $this->command('module:current');
    $this->assertSame(1, $status);
    $this->assertStringContainsString('no longer exists', $output);

    [$status, $output] = $this->command('module:make:model', ['module' => 'Post'], true);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('module:use --clear', $output);

    $this->command('module:use', ['--clear' => true]);
    $this->assertStringContainsString('No module is selected', $this->command('module:current')[1]);
});

test('use rejects unknown modules', function () {
    $this->assertSame(1, $this->command('module:use', ['module' => 'Missing'])[0]);
    $this->assertSame(1, $this->command('module:use')[0]);
});
