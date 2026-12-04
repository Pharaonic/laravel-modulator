<?php

declare(strict_types=1);

/*
 * Runs module:disable with Laravel\Octane\Octane defined, in a PHP process of
 * its own: a class cannot be unloaded, so the rest of the suite never sees it.
 * Prints [exit code, output] as JSON.
 */

use Pharaonic\Laravel\Modulator\Support\SafeFilesystem;
use Pharaonic\Laravel\Modulator\Tests\TestCase;

require __DIR__.'/../../vendor/autoload.php';

eval('namespace Laravel\\Octane; final class Octane {}');

$case = new class('octane') extends TestCase
{
    /**
     * @return array{0: int, 1: string}
     */
    public function disable(string $module): array
    {
        $this->setUp();

        try {
            $this->directory('Modules/'.$module.'/app');
            $this->reload();

            return $this->command('module:disable', ['module' => $module]);
        } finally {
            // Not tearDown(): from PHPUnit 10 it needs a running test runner.
            SafeFilesystem::deleteDirectory($this->base);
        }
    }
};

echo json_encode($case->disable('Blog'));
