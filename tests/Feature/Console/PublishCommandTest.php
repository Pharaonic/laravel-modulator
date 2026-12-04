<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Pharaonic\Laravel\Modulator\Facades\Modules;
use Pharaonic\Laravel\Modulator\Tests\Concerns\PublishCommandHelpers;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

uses(TestCase::class, PublishCommandHelpers::class);

beforeEach(function () {
    $this->write('vendor/composer/installed.json', (string) json_encode(['packages' => [[
        'name' => 'acme/kiosk',
        'pretty_version' => '1.0.0',
        'install-path' => '../acme/kiosk',
        'extra' => ['pharaonic' => ['modulator' => ['pools' => [['path' => 'modules']]]]],
    ]]]));
    $this->write('vendor/acme/kiosk/modules/Kiosk/app/Screen.php', '<?php namespace Modules\\Kiosk; class Screen {}');
    $this->write('vendor/acme/kiosk/modules/Kiosk/routes/web.php', "<?php Route::get('kiosk', function () { return 'kiosk'; });");
    $this->write('vendor/acme/kiosk/modules/Kiosk/Modules/Printer/app/Driver.php', '<?php namespace Modules\\Kiosk\\Printer; class Driver {}');

    $this->reload();
});

test('publishing copies the module and the local copy wins', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk'])->assertExitCode(0);

    $this->assertFileExists($this->local('app/Screen.php'));
    $this->assertFileExists($this->local('routes/web.php'));
    $this->assertDirectoryDoesNotExist($this->local('Modules'), 'Children are not published unless asked.');
    $this->assertFileExists($this->base.'/vendor/acme/kiosk/modules/Kiosk/app/Screen.php', 'The package is never modified.');

    $this->reload();

    $this->assertSame('local', Modules::find('Kiosk')->pool());
    $this->assertSame('acme/kiosk', Modules::find('Kiosk/Printer')->pool());
    $this->assertSame('Kiosk', Modules::find('Kiosk')->id(), 'The identity is preserved.');
});

test('the lock tells what the package changed since the copy', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk'])->assertExitCode(0);

    $lock = json_decode((string) file_get_contents($this->local('module.lock')), true);
    $this->assertSame('Kiosk', $lock['module']);
    $this->assertSame('acme/kiosk', $lock['package']);
    $this->assertSame('1.0.0', $lock['version']);
    $this->assertFalse($lock['children']);
    $this->assertSame(['app/Screen.php', 'routes/web.php'], array_keys($lock['files']));

    $this->reload();
    [, $output] = $this->command('module:source', ['module' => 'Kiosk']);
    $this->assertStringContainsString('Published: from acme/kiosk 1.0.0', $output);
    $this->assertStringNotContainsString('was published from', $this->command('module:doctor')[1], 'An untouched copy is fine.');

    $this->write('Modules/Kiosk/app/Screen.php', '<?php namespace Modules\\Kiosk; class Screen { /* local */ }');
    $this->assertStringNotContainsString('was published from', $this->command('module:doctor')[1], 'Local edits alone are the point of a copy.');

    $this->write('vendor/acme/kiosk/modules/Kiosk/routes/web.php', "<?php Route::get('kiosk', function () { return 'kiosk 2'; });");
    $this->write('vendor/acme/kiosk/modules/Kiosk/app/Screen.php', '<?php namespace Modules\\Kiosk; class Screen { /* 2.0 */ }');
    $this->write('vendor/acme/kiosk/modules/Kiosk/app/Ticket.php', '<?php namespace Modules\\Kiosk; class Ticket {}');
    $installed = json_decode((string) file_get_contents($this->base.'/vendor/composer/installed.json'), true);
    $installed['packages'][0]['pretty_version'] = '2.0.0';
    $this->write('vendor/composer/installed.json', (string) json_encode($installed));

    [, $output] = $this->command('module:doctor');
    $this->assertStringContainsString('[Kiosk] was published from acme/kiosk 1.0.0, and the package (now 2.0.0) changed since: app/Screen.php, app/Ticket.php, routes/web.php.', $output);
    $this->assertStringContainsString('Changed in both the package and your copy: app/Screen.php.', $output);

    $this->artisan('module:publish', ['module' => 'Kiosk', '--force' => true])->assertExitCode(0);
    $this->assertSame('2.0.0', json_decode((string) file_get_contents($this->local('module.lock')), true)['version']);
    $this->assertStringNotContainsString('was published from', $this->command('module:doctor')[1], 'Publishing again resets the lock.');
});

test('children are published on request', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk', '--with-children' => true])->assertExitCode(0);

    $this->assertFileExists($this->local('Modules/Printer/app/Driver.php'));

    $this->reload();
    $this->assertSame('local', Modules::find('Kiosk/Printer')->pool());
});

test('a single child can be published without its parent', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk/Printer'])->assertExitCode(0);

    $this->assertFileExists($this->local('Modules/Printer/app/Driver.php'));
    $this->assertDirectoryDoesNotExist($this->local('app'));

    $this->reload();
    $this->assertSame('acme/kiosk', Modules::find('Kiosk')->pool());
    $this->assertSame('local', Modules::find('Kiosk/Printer')->pool());
});

test('dry run writes nothing', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk', '--dry-run' => true])
        ->expectsOutput('Dry run: nothing was written.')
        ->assertExitCode(0);

    $this->assertDirectoryDoesNotExist($this->local());
});

test('local modifications need force and are backed up', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk'])->assertExitCode(0);
    $this->artisan('module:publish', ['module' => 'Kiosk'])->expectsOutput('The local copy already matches the package.')->assertExitCode(0);

    $this->write($this->local('app/Screen.php'), '<?php namespace Modules\\Kiosk; class Screen { /* customised */ }');
    $this->write($this->local('app/Extra.php'), '<?php namespace Modules\\Kiosk; class Extra {}');
    $this->write($this->local('Modules/Local/app/Thing.php'), '<?php namespace Modules\\Kiosk\\Local; class Thing {}');

    $this->artisan('module:publish', ['module' => 'Kiosk'])
        ->expectsOutput('Changes: 0 added, 1 changed, 1 removed (relative to the local copy).')
        ->expectsOutput('A local copy exists and differs from the package. Review the changes above, then run again with --force (the local copy is kept as a backup).')
        ->assertExitCode(1);
    $this->assertStringContainsString('customised', (string) file_get_contents($this->local('app/Screen.php')));

    $this->artisan('module:publish', ['module' => 'Kiosk', '--force' => true])->assertExitCode(0);

    $this->assertStringNotContainsString('customised', (string) file_get_contents($this->local('app/Screen.php')));
    $this->assertFileDoesNotExist($this->local('app/Extra.php'));
    $this->assertFileExists($this->local('Modules/Local/app/Thing.php'), 'Local child modules survive a forced publish.');

    $backups = glob($this->base.'/storage/framework/modulator/backups/kiosk-*') ?: [];
    $this->assertCount(1, $backups);
    $this->assertStringContainsString('customised', (string) file_get_contents($backups[0].'/app/Screen.php'));
    $this->assertSame([], glob($this->base.'/storage/framework/modulator/tmp/*') ?: [], 'The workspace is cleaned up.');
});

test('removing the local override restores the package after a rebuild', function () {
    $this->artisan('module:publish', ['module' => 'Kiosk'])->assertExitCode(0);
    $this->reload();
    $this->assertSame('local', Modules::find('Kiosk')->pool());

    (new Filesystem)->deleteDirectory($this->local());
    $this->artisan('module:discover')->assertExitCode(0);
    $this->reload();

    $this->assertSame('acme/kiosk', Modules::find('Kiosk')->pool());
});

test('invalid and non package modules are refused', function () {
    $this->directory('Modules/Mine/app');
    $this->reload();

    $this->artisan('module:publish', ['module' => '../Kiosk'])->assertExitCode(1);
    $this->artisan('module:publish', ['module' => 'Ghost'])
        ->expectsOutput('Module [Ghost] is not provided by a package, so there is nothing to publish.')
        ->assertExitCode(1);
    $this->artisan('module:publish', ['module' => 'Mine'])
        ->expectsOutput('Module [Mine] is not provided by a package, so there is nothing to publish.')
        ->assertExitCode(1);
});

test('publishing to a pool with another namespace root is refused', function () {
    $this->reload(['generation' => ['pool' => 'app', 'stubs' => null]]);

    $this->artisan('module:publish', ['module' => 'Kiosk'])
        ->expectsOutput('Pool [app] cannot receive published modules: it must be an application pool with the app/ layout.')
        ->assertExitCode(1);
});
