<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Illuminate\Container\Container;
use Pharaonic\Laravel\Modulator\Discovery\PoolResolver;

/**
 * Helpers and state of Unit/Discovery/PoolResolverTest.php.
 */
trait PoolResolverHelpers
{
    private function resolver(): PoolResolver
    {
        return new PoolResolver(new Container, $this->base.'/vendor');
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     */
    private function installed(array $packages): void
    {
        $this->write('vendor/composer/installed.json', (string) json_encode(['packages' => $packages]));
    }
}
