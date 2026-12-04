<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/ViteTest.php.
 */
trait ViteHelpers
{
    /**
     * Shop (CSS and JS), its child Shop/Orders (JS), Blog (CSS) and Admin (no entries).
     */
    private function modules(array $modulator = []): void
    {
        foreach (['Shop', 'Shop/Modules/Orders', 'Blog'] as $module) {
            $this->directory('Modules/'.$module.'/app');
        }

        $this->write('Modules/Shop/resources/css/app.css', 'body {}');
        $this->write('Modules/Shop/resources/js/app.js', '');
        $this->write('Modules/Shop/resources/js/admin.js', '');
        $this->write('Modules/Shop/Modules/Orders/resources/js/app.js', '');
        $this->write('Modules/Blog/resources/css/app.css', '');
        $this->directory('Modules/Admin/app');
        $this->reload($modulator);
    }

    /**
     * @return list<string>
     */
    private function entries(array $parameters = []): array
    {
        [$status, $output] = $this->command('module:vite', $parameters);
        $this->assertSame(0, $status, $output);

        return json_decode($output, true);
    }

    private function render(string $blade): string
    {
        $file = $this->write('resources/views/vite-probe-'.md5($blade).'.blade.php', $blade);

        return view()->file($file)->render();
    }
}
