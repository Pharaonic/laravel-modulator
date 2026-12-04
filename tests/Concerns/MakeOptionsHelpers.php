<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/Console/MakeOptionsTest.php.
 */
trait MakeOptionsHelpers
{
    private function file(string $path): string
    {
        $file = $this->base.'/Modules/Shop/'.$path;
        $this->assertFileExists($file);
        token_get_all((string) file_get_contents($file), TOKEN_PARSE);

        return (string) file_get_contents($file);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function make(string $type, array $parameters): string
    {
        [$status, $output] = $this->command('module:make:'.$type, ['module' => 'Shop'] + $parameters);
        $this->assertSame(0, $status, $type.': '.$output);

        return $output;
    }
}
