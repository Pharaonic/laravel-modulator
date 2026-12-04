<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Pharaonic\Laravel\Modulator\Data\Diagnostic;
use Pharaonic\Laravel\Modulator\Discovery\Source;
use Pharaonic\Laravel\Modulator\ModuleRegistry;

/**
 * Helpers and state of Unit/ModuleRegistryTest.php.
 */
trait ModuleRegistryHelpers
{
    /**
     * @param  list<string>  $dependencies
     */
    private function source(string $id, string $pool = 'local', int $priority = 100, array $dependencies = [], ?string $package = null): Source
    {
        return new Source($id, $pool, $priority, '/'.$pool.'/'.$id, 'Modules\\'.str_replace('/', '\\', $id), $package, false, $dependencies);
    }

    /**
     * @return list<string>
     */
    private function errors(ModuleRegistry $registry): array
    {
        return array_values(array_map(static function (Diagnostic $diagnostic): string {
            return $diagnostic->message();
        }, array_filter($registry->diagnostics(), static function (Diagnostic $diagnostic): bool {
            return $diagnostic->isError();
        })));
    }
}
