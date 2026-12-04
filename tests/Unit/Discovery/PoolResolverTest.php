<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Contracts\Pool;
use Pharaonic\Laravel\Modulator\DirectoryPool;
use Pharaonic\Laravel\Modulator\Discovery\PoolResolver;
use Pharaonic\Laravel\Modulator\Tests\Concerns\PoolResolverHelpers;
use Pharaonic\Laravel\Modulator\Tests\Fixtures\TenantPool;
use Pharaonic\Laravel\Modulator\Tests\Unit\FilesystemTestCase;

uses(FilesystemTestCase::class, PoolResolverHelpers::class);

test('configured pools accept arrays and pool classes', function () {
    $pools = $this->resolver()->configured([
        'local' => ['path' => '/srv/Modules', 'namespace' => 'Modules', 'priority' => 100],
        'app' => ['path' => '/srv/app/Modules', 'namespace' => 'App\\Modules', 'priority' => 90, 'legacy' => true],
        'tenant' => TenantPool::class,
    ]);

    $this->assertSame(['local', 'app', 'tenant'], array_map(static function (Pool $pool): string {
        return $pool->name();
    }, $pools));
    $this->assertInstanceOf(DirectoryPool::class, $pools[1]);
    $this->assertTrue($pools[1]->isLegacy());
    $this->assertSame('App\\Modules', $pools[1]->namespace());
});

test('invalid configured pools are rejected', function ($pools, string $message) {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage($message);

    $this->resolver()->configured($pools);
})->with([
    'not an array' => ['Modules', 'must be an array'],
    'no path' => [['local' => ['namespace' => 'Modules']], 'needs a "path"'],
    'bad namespace' => [['local' => ['path' => '/x', 'namespace' => 'Mod ules']], 'invalid "namespace"'],
    'bad priority' => [['local' => ['path' => '/x', 'priority' => '100']], '"priority" must be an integer'],
    'not a pool class' => [['local' => \stdClass::class], 'must implement'],
]);

test('packages declare pools in composer extra', function () {
    $this->directory('vendor/acme/shop/modules/Shop/app');
    $this->directory('vendor/acme/blog/modules');
    $this->directory('vendor/acme/blog/extra');
    $this->installed([
        ['name' => 'acme/shop', 'install-path' => '../acme/shop', 'extra' => ['pharaonic' => ['modulator' => ['pools' => [['path' => 'modules']]]]]],
        ['name' => 'acme/blog', 'install-path' => '../acme/blog', 'extra' => ['pharaonic' => ['modulator' => ['pools' => [
            ['path' => 'modules', 'namespace' => 'Acme\\Modules', 'priority' => 60],
            ['path' => 'extra'],
        ]]]]],
        ['name' => 'laravel/framework', 'install-path' => '../laravel/framework'],
    ]);

    $result = $this->resolver()->packages();

    $this->assertSame([], $result['diagnostics']);
    $this->assertSame(['acme/blog', 'acme/blog:2', 'acme/shop'], array_map(static function (Pool $pool): string {
        return $pool->name();
    }, $result['pools']));
    $this->assertSame('Acme\\Modules', $result['pools'][0]->namespace());
    $this->assertSame(60, $result['pools'][0]->priority());
    $this->assertSame(PoolResolver::PACKAGE_PRIORITY, $result['pools'][2]->priority());
    $this->assertSame('acme/shop', $result['pools'][2]->package());
    $this->assertSame(realpath($this->base.'/vendor/acme/shop/modules'), $result['pools'][2]->path());
});

test('package pool paths cannot escape the package', function () {
    $this->directory('vendor/acme/shop');
    $this->directory('vendor/acme/other/modules');
    $this->installed([
        ['name' => 'acme/shop', 'install-path' => '../acme/shop', 'extra' => ['pharaonic' => ['modulator' => ['pools' => [['path' => '../other/modules'], ['path' => 'missing'], ['path' => 5]]]]]],
    ]);

    $result = $this->resolver()->packages();

    $this->assertSame([], $result['pools']);
    $this->assertCount(3, $result['diagnostics']);
    $this->assertStringContainsString('does not exist inside the package', $result['diagnostics'][0]->message());
});

test('composer 1 installed json is supported', function () {
    $this->directory('vendor/acme/shop/modules');
    $this->write('vendor/composer/installed.json', (string) json_encode([
        ['name' => 'acme/shop', 'extra' => ['pharaonic' => ['modulator' => ['pools' => ['path' => 'modules']]]]],
    ]));

    $this->assertSame('acme/shop', $this->resolver()->packages()['pools'][0]->name());
});
