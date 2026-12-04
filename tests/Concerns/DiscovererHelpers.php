<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Pharaonic\Laravel\Modulator\DirectoryPool;
use Pharaonic\Laravel\Modulator\Discovery\Discoverer;
use Pharaonic\Laravel\Modulator\Discovery\Source;

/**
 * Helpers and state of Unit/Discovery/DiscovererTest.php.
 */
trait DiscovererHelpers
{
    /**
     * @return array<string, Source>
     */
    private function discover(DirectoryPool ...$pools): array
    {
        $result = (new Discoverer)->discover(array_values($pools));
        $sources = [];

        foreach ($result['sources'] as $source) {
            $sources[$source->id] = $source;
        }

        return $sources;
    }

    private function pool(string $name = 'local', string $namespace = 'Modules', bool $legacy = false, string $directory = 'Modules'): DirectoryPool
    {
        return new DirectoryPool($name, $this->base.'/'.$directory, $namespace, 100, null, $legacy);
    }
}
