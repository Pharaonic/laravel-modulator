<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/ManifestCacheTest.php.
 */
trait ManifestCacheHelpers
{
    /**
     * Every application the test boots caches the manifest.
     */
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('pharaonic.modulator.discovery.cache', true);
    }

    private function manifest(): string
    {
        return $this->base.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'modulator.php';
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return require $this->manifest();
    }
}
