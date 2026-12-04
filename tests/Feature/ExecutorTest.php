<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Pharaonic\Laravel\Modulator\Facades\Modules;
use Pharaonic\Laravel\Modulator\Support\ExecutorPaths;
use Pharaonic\Laravel\Modulator\Tests\Concerns\ExecutorHelpers;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

uses(TestCase::class, ExecutorHelpers::class);

const EXECUTOR_PACKAGE = 'Pharaonic\\Laravel\\Executor\\ExecutorServiceProvider';

test('the generator writes an executor that execute runs', function () {
    $this->requiresPackage(EXECUTOR_PACKAGE, 'pharaonic/laravel-executor');
    $this->directory('Modules/Shop/app');
    $this->reload();

    [$status, $output] = $this->command('module:make:executor', ['module' => 'Shop', 'name' => 'ImportCountries']);
    $this->assertSame(0, $status, $output);

    $files = glob($this->base.'/Modules/Shop/executors/*_import_countries.php') ?: [];
    $this->assertCount(1, $files, 'make:executor wrote it into the module.');
    $this->write('Modules/Shop/executors/'.basename($files[0]), str_replace("    public function up(): void\n    {\n        //", "    public function up(): void\n    {\n        cache()->increment('countries');", (string) file_get_contents($files[0])));

    $this->reload();
    $this->app['config']->set('database.default', 'testing');
    $this->app['config']->set('pharaonic.executor.connection', 'testing');
    $this->assertSame(0, $this->command('migrate', ['--database' => 'testing'])[0]);
    $this->assertContains(str_replace('\\', '/', $this->base).'/Modules/Shop/executors', $this->paths());

    [$status, $output] = $this->command('execute');
    $this->assertSame(0, $status, $output);
    $this->assertSame(1, cache('countries'), 'execute ran the module executor.');
});

test('only enabled modules with an executors directory are added', function () {
    $this->requiresPackage(EXECUTOR_PACKAGE, 'pharaonic/laravel-executor');
    $this->directory('Modules/Shop/app');
    $this->directory('Modules/Shop/executors');
    $this->directory('Modules/Blog/app');
    $this->directory('Modules/Blog/executors');
    $this->directory('Modules/Admin/app');
    $this->reload(['disabled' => ['Blog']]);

    $paths = $this->paths();
    $base = str_replace('\\', '/', $this->base);
    $this->assertContains($base.'/Modules/Shop/executors', $paths);
    $this->assertNotContains($base.'/Modules/Blog/executors', $paths, 'A disabled module is left out.');
    $this->assertNotContains($base.'/Modules/Admin/executors', $paths, 'A module without executors/ is left out.');
});

test('without laravel executor nothing is added and the generator refuses', function () {
    $this->withoutPackage(EXECUTOR_PACKAGE, 'pharaonic/laravel-executor');
    $this->directory('Modules/Shop/app');
    $this->directory('Modules/Shop/executors');
    $this->reload();

    $app = new Application($this->base);
    ExecutorPaths::register($app, Modules::find('Shop'));
    $this->assertFalse($app->bound(ExecutorPaths::MANAGER));

    [$status, $output] = $this->command('module:make:executor', ['module' => 'Shop', 'name' => 'ImportCountries']);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('composer require pharaonic/laravel-executor', $output);
    $this->assertSame([], glob($this->base.'/Modules/Shop/executors/*.php') ?: []);
});
