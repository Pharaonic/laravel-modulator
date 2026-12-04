<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/Console/MakeCommandsTest.php.
 */
trait MakeCommandsHelpers
{
    private function assertValidPhp(string $file): void
    {
        $this->assertFileExists($file);
        token_get_all((string) file_get_contents($file), TOKEN_PARSE);
    }
}
