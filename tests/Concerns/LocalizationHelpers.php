<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Pharaonic\Laravel\Modulator\Support\Message;

/**
 * Helpers and state of Feature/LocalizationTest.php.
 */
trait LocalizationHelpers
{
    /**
     * @return array<string, string>
     */
    private function lines(string $locale): array
    {
        $lines = require Message::path().'/'.$locale.'/messages.php';
        $this->assertIsArray($lines);

        return $lines;
    }
}
