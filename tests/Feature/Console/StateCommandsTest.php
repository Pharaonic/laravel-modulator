<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Facades\Modules;
use Pharaonic\Laravel\Modulator\Tests\Concerns\StateCommandsHelpers;
use Pharaonic\Laravel\Modulator\Tests\TestCase;
use Symfony\Component\Process\Process;

uses(TestCase::class, StateCommandsHelpers::class);

beforeEach(function () {
    $this->directory('Modules/Catalog/app');
    $this->directory('Modules/Shop/app');
    $this->directory('Modules/Shop/Modules/Orders/app');
    $this->define('Modules/Shop', ['dependencies' => ['Catalog']]);
    $this->directory('Modules/Blog/app');

    $this->reload();
});

// Octane is detected by its class, which a process cannot unload: the scenario
// runs in a PHP process of its own (tests/Fixtures/octane.php).
test('octane users are told to reload it', function () {
    $process = new Process([PHP_BINARY, __DIR__.'/../../Fixtures/octane.php']);
    $process->mustRun();

    [$status, $output] = json_decode($process->getOutput(), true);

    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString('"php artisan queue:restart" and "php artisan octane:reload"', $output);
});

test('disabling publishes the config and keeps its comments', function () {
    [$status, $output] = $this->command('module:disable', ['module' => 'Blog']);

    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString('Disabled [Blog].', $output);
    $this->assertStringContainsString('php artisan queue:restart', $output);
    $this->assertStringNotContainsString('octane:reload', $output, 'Octane is not installed.');
    $this->assertSame(['Blog'], $this->disabled());
    $this->assertStringContainsString("// 'Analytics',", (string) file_get_contents($this->config()));

    $this->reload();
    $this->assertFalse(Modules::find('Blog')->isEnabled());

    [$status, $output] = $this->command('module:disable', ['module' => 'Blog']);
    $this->assertSame(0, $status);
    $this->assertStringContainsString('already disabled', $output);
});

test('disabling a parent disables its children but keeps their state', function () {
    [$status, $output] = $this->command('module:disable', ['module' => 'Shop']);

    $this->assertSame(0, $status, $output);
    $this->assertStringContainsString('[Shop/Orders]', $output);
    $this->assertSame(['Shop'], $this->disabled(), 'The child is not written to the config.');

    $this->reload();
    $this->assertFalse(Modules::find('Shop/Orders')->isEnabled());

    $this->command('module:enable', ['module' => 'Shop']);
    $this->reload();
    $this->assertTrue(Modules::find('Shop/Orders')->isEnabled());
});

test('disabling a dependency fails unless cascading', function () {
    [$status, $output] = $this->command('module:disable', ['module' => 'Catalog']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('Shop (Disabled because its dependency [Catalog] is disabled.)', $output);
    $this->assertStringContainsString('Nothing was changed', $output);
    $this->assertFileDoesNotExist($this->config());

    [$status, $output] = $this->command('module:disable', ['module' => 'Catalog', '--cascade' => true]);
    $this->assertSame(1, $status, 'A non-interactive cascade needs --force.');
    $this->assertFileDoesNotExist($this->config());

    [$status, $output] = $this->command('module:disable', ['module' => 'Catalog', '--cascade' => true, '--force' => true]);
    $this->assertSame(0, $status, $output);
    $this->assertSame(['Catalog'], $this->disabled());

    $this->reload();
    $this->assertFalse(Modules::find('Shop')->isEnabled());
});

test('enabling a child cannot bypass its disabled parent', function () {
    $this->write('config/pharaonic/modulator.php', "<?php\n\nreturn [\n    'disabled' => [\n        'Shop',\n        'Shop/Orders',\n    ],\n];\n");
    $this->reload();

    [$status, $output] = $this->command('module:enable', ['module' => 'Shop/Orders']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('cannot be enabled; nothing was changed', $output);
    $this->assertStringContainsString('Shop: Disabled in configuration', $output);
    $this->assertSame(['Shop', 'Shop/Orders'], $this->disabled());

    [$status, $output] = $this->command('module:enable', ['module' => 'Shop/Orders', '--with-parents' => true]);

    $this->assertSame(0, $status, $output);
    $this->assertSame([], $this->disabled());
});

test('enabling can enable the dependencies on request', function () {
    $this->write('config/pharaonic/modulator.php', "<?php return ['disabled' => ['Catalog', 'Shop']];");
    $this->reload();

    $this->assertSame(1, $this->command('module:enable', ['module' => 'Shop'])[0]);
    $this->assertSame(0, $this->command('module:enable', ['module' => 'Shop', '--with-dependencies' => true])[0]);
    $this->assertSame([], $this->disabled());

    [$status, $output] = $this->command('module:enable', ['module' => 'Shop']);
    $this->assertSame(0, $status);
    $this->assertStringContainsString('already enabled', $output);
});

test('a computed list is refused and left untouched', function () {
    $code = "<?php return ['disabled' => explode(',', (string) env('MODULES_DISABLED', ''))];";
    $this->write('config/pharaonic/modulator.php', $code);

    [$status, $output] = $this->command('module:disable', ['module' => 'Blog']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('cannot be edited safely', $output);
    $this->assertSame($code, file_get_contents($this->config()));
});

test('unknown and invalid modules are rejected', function () {
    $this->assertSame(1, $this->command('module:disable', ['module' => 'Missing'])[0]);
    $this->assertSame(1, $this->command('module:disable', ['module' => '../Shop'])[0]);
    $this->assertSame(1, $this->command('module:enable', ['module' => 'shop'])[0]);
    $this->assertFileDoesNotExist($this->config());
});

test('production needs force', function () {
    $this->app['env'] = 'production';

    $this->assertSame(1, $this->command('module:disable', ['module' => 'Blog'])[0]);
    $this->assertFileDoesNotExist($this->config());
    $this->assertSame(0, $this->command('module:disable', ['module' => 'Blog', '--force' => true])[0]);
});

test('status shows the configured and effective state', function () {
    $this->write('config/pharaonic/modulator.php', "<?php return ['disabled' => ['Catalog']];");
    $this->reload();

    [$status, $output] = $this->command('module:status');
    $this->assertSame(0, $status);
    $this->assertMatchesRegularExpression('/Shop\s+\|\s+enabled\s+\|\s+disabled\s+\|\s+Disabled because its dependency \[Catalog\]/', $output);

    [$status, $output] = $this->command('module:status', ['module' => 'Shop/Orders']);
    $this->assertSame(0, $status);
    $this->assertStringContainsString('Configured: enabled', $output);
    $this->assertStringContainsString('Effective:  disabled', $output);
    $this->assertStringContainsString('Shop/Orders: Disabled because its parent [Shop] is disabled.', $output);
    $this->assertStringContainsString('Catalog: Disabled in configuration', $output);
});
