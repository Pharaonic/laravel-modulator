<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Pharaonic\Laravel\Modulator\Support\ExecutorPaths;

/**
 * Helpers and state of Feature/ExecutorTest.php.
 */
trait ExecutorHelpers
{
    /**
     * @return list<string>
     */
    private function paths(): array
    {
        return array_map(static function (string $path): string {
            return str_replace('\\', '/', $path);
        }, app(ExecutorPaths::MANAGER)->getPool()->getPaths());
    }
}
