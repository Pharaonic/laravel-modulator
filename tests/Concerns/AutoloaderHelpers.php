<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Unit/Autoload/AutoloaderTest.php.
 */
trait AutoloaderHelpers
{
    /**
     * @param  array<string, string>  $classmap
     * @param  array<string, list<string>>  $psr4
     */
    private function composer(array $classmap, array $psr4): void
    {
        $this->write('vendor/composer/autoload_classmap.php', '<?php return '.var_export($classmap, true).';');
        $this->write('vendor/composer/autoload_psr4.php', '<?php return '.var_export($psr4, true).';');
    }
}
