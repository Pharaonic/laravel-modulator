<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/Console/PublishCommandTest.php.
 */
trait PublishCommandHelpers
{
    private function local(string $path = ''): string
    {
        return $this->base.'/Modules/Kiosk'.($path === '' ? '' : '/'.$path);
    }
}
