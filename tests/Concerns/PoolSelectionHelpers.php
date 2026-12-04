<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/PoolSelectionTest.php.
 */
trait PoolSelectionHelpers
{
    /**
     * Install a fake Composer package "acme/<name>" that declares a pool.
     *
     * @param  array<string, mixed>  $pool
     */
    protected function package(string $name, array $pool = ['path' => 'modules']): string
    {
        $root = $this->directory('vendor/acme/'.$name);
        $file = $this->base.'/vendor/composer/installed.json';
        $installed = is_file($file) ? json_decode((string) file_get_contents($file), true) : ['packages' => []];
        $installed['packages'][] = [
            'name' => 'acme/'.$name,
            'install-path' => '../acme/'.$name,
            'extra' => ['pharaonic' => ['modulator' => ['pools' => [$pool]]]],
        ];
        $this->write('vendor/composer/installed.json', (string) json_encode($installed));

        return $root;
    }
}
