<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Pharaonic\Laravel\Modulator\Support\ConfigEditor;

/**
 * Helpers and state of Feature/Console/StateCommandsTest.php.
 */
trait StateCommandsHelpers
{
    private function config(): string
    {
        return $this->base.'/config/pharaonic/modulator.php';
    }

    /**
     * @return list<string>
     */
    private function disabled(): array
    {
        return (new ConfigEditor)->read((string) file_get_contents($this->config()));
    }
}
