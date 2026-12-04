<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Helpers and state of Feature/ComposerAutoloadTest.php.
 */
trait ComposerAutoloadHelpers
{
    /**
     * @var string|null
     */
    private static $root;

    /**
     * @var string
     */
    private static $composer;

    private function customise(string $module): void
    {
        $base = self::$root.'/app/'.$module;

        foreach (['app/Models/Product.php', 'app/Providers/ShopServiceProvider.php'] as $file) {
            file_put_contents($base.'/'.$file, str_replace("'package'", "'local'", (string) file_get_contents($base.'/'.$file)));
        }

        file_put_contents($base.'/resources/views/hello.blade.php', 'local view');
    }

    private function reset(): void
    {
        $files = new Filesystem;
        $files->deleteDirectory(self::$root.'/app/Modules');

        foreach (['modulator.php', 'config.php', 'routes.php'] as $cache) {
            if (is_file($path = self::$root.'/app/bootstrap/cache/'.$cache)) {
                $files->delete($path);
            }
        }

        $files->deleteDirectory(self::$root.'/app/storage/framework/modulator');
        $files->cleanDirectory(self::$root.'/app/storage/framework/views');
    }

    /**
     * @return array<string, mixed>
     */
    private function probe(): array
    {
        $process = new Process([PHP_BINARY, 'probe.php'], self::$root.'/app');
        $process->mustRun();

        $result = json_decode($process->getOutput(), true);
        $this->assertIsArray($result, $process->getOutput().$process->getErrorOutput());

        return $result;
    }

    /**
     * @param  list<string>  $arguments
     */
    private function artisan(array $arguments): void
    {
        $process = $this->runArtisan($arguments);

        $this->assertSame(0, $process->getExitCode(), 'artisan '.implode(' ', $arguments).":\n".$process->getOutput().$process->getErrorOutput());
    }

    /**
     * @param  list<string>  $arguments
     * @param  array<string, string|false>  $env
     */
    private function runArtisan(array $arguments, array $env = [], bool $noInteraction = true): Process
    {
        $process = new Process(array_merge([PHP_BINARY, 'artisan'], $arguments, $noInteraction ? ['--no-interaction'] : []), self::$root.'/app', $env === [] ? null : $env);
        $process->run();

        return $process;
    }

    /**
     * @param  list<string>  $arguments
     */
    private static function composer(array $arguments): void
    {
        // On Windows, "composer" is a composer.bat wrapper: run it directly, not through PHP.
        $command = preg_match('/\\.(bat|cmd|exe)$/i', self::$composer) === 1 ? [self::$composer] : [PHP_BINARY, self::$composer];
        $process = new Process(array_merge($command, $arguments), self::$root.'/app', ['COMPOSER_NO_INTERACTION' => '1']);
        $process->setTimeout(600);
        $process->mustRun();
    }

    /**
     * The exact versions of the packages this repository requires to run
     * (not its development tools), as installed.
     *
     * @return array<string, string>
     */
    private static function installedVersions(): array
    {
        $installed = json_decode((string) file_get_contents(__DIR__.'/../../vendor/composer/installed.json'), true);
        $dev = $installed['dev-package-names'] ?? [];
        $versions = [];

        foreach ($installed['packages'] ?? $installed as $entry) {
            $name = $entry['name'] ?? null;

            if (is_string($name) && ! in_array($name, $dev, true)) {
                $versions[$name] = (string) $entry['version'];
            }
        }

        ksort($versions);

        return $versions;
    }
}
