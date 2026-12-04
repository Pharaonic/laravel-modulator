<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Facades\Modules;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->write('Modules/Shop/app/Cart.php', '<?php namespace Modules\\Shop; class Cart {}');
    $this->directory('Modules/Shop/Modules/Orders/app');
    $this->directory('Modules/Blog/app');
    $this->directory('Modules/Catalog/app');
    $this->define('Modules/Blog', ['dependencies' => ['Catalog']]);
    $this->write('vendor/composer/installed.json', (string) json_encode(['packages' => [[
        'name' => 'acme/kiosk',
        'install-path' => '../acme/kiosk',
        'extra' => ['pharaonic' => ['modulator' => ['pools' => [['path' => 'modules']]]]],
    ]]]));
    $this->directory('vendor/acme/kiosk/modules/Kiosk/app');
    $this->directory('Modules/Kiosk/app');
    $this->reload();
});

test('dry run and non interactive runs delete nothing', function () {
    [$status, $output] = $this->command('module:delete', ['module' => 'Blog', '--dry-run' => true]);
    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString('Dry run', $output);

    [$status, $output] = $this->command('module:delete', ['module' => 'Blog']);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('--force', $output);

    $this->assertDirectoryExists($this->base.'/Modules/Blog');
});

test('force deletes the module', function () {
    $this->assertSame(0, $this->command('module:delete', ['module' => 'Blog', '--force' => true])[0]);

    $this->assertDirectoryDoesNotExist($this->base.'/Modules/Blog');
    $this->assertDirectoryExists($this->base.'/Modules');
    $this->assertSame([], glob($this->base.'/storage/framework/modulator/tmp/*') ?: []);

    $this->reload();
    $this->assertNull(Modules::find('Blog'));
});

test('the confirmation is asked on interactive consoles', function () {
    putenv('SHELL_INTERACTIVE=1');

    $this->artisan('module:delete', ['module' => 'Blog'])
        ->expectsQuestion('Delete ['.realpath($this->base.'/Modules/Blog').'] and everything in it?', false)
        ->assertExitCode(1);

    $this->assertDirectoryExists($this->base.'/Modules/Blog');
});

test('modules with dependents or children are kept', function () {
    [$status, $output] = $this->command('module:delete', ['module' => 'Catalog', '--force' => true]);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('[Blog] depend on it', $output);

    [$status, $output] = $this->command('module:delete', ['module' => 'Shop', '--force' => true]);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('--with-children', $output);

    $this->assertSame(0, $this->command('module:delete', ['module' => 'Shop', '--force' => true, '--with-children' => true])[0]);
    $this->assertDirectoryDoesNotExist($this->base.'/Modules/Shop');
});

test('package code is never deleted and a local override falls back after deletion', function () {
    $this->assertSame('local', Modules::find('Kiosk')->pool());

    [$status, $output] = $this->command('module:delete', ['module' => 'Kiosk', '--force' => true]);
    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString('becomes active', $output);

    $this->reload();
    $this->assertSame('acme/kiosk', Modules::find('Kiosk')->pool());

    [$status, $output] = $this->command('module:delete', ['module' => 'Kiosk', '--force' => true]);
    $this->assertSame(1, $status);
    $this->assertStringContainsString('Remove the package with Composer', $output);
    $this->assertDirectoryExists($this->base.'/vendor/acme/kiosk/modules/Kiosk');
});

test('symlinked modules are not followed', function () {
    $outside = self::temporaryDirectory('modulator-outside');
    mkdir($outside.'/app');
    symlink($outside, $this->base.'/Modules/Linked');
    $this->reload();

    $this->assertSame(1, $this->command('module:delete', ['module' => 'Linked', '--force' => true])[0]);
    $this->assertDirectoryExists($outside.'/app');

    // A directory symlink is removed with rmdir() on Windows, unlink() elsewhere.
    PHP_OS_FAMILY === 'Windows' ? rmdir($this->base.'/Modules/Linked') : unlink($this->base.'/Modules/Linked');
    rmdir($outside.'/app');
    rmdir($outside);
});
