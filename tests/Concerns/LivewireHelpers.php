<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/LivewireTest.php.
 */
trait LivewireHelpers
{
    private function livewireComponent(string $module, string $namespace, string $class, string $html): void
    {
        $position = strrpos($class, '\\');
        $short = $position === false ? $class : substr($class, $position + 1);
        $namespace = trim($namespace.'\\Http\\Livewire\\'.($position === false ? '' : substr($class, 0, $position)), '\\');

        $this->write($module.'/app/Http/Livewire/'.str_replace('\\', '/', $class).'.php', <<<PHP
<?php

namespace {$namespace};

use Livewire\\Component;

class {$short} extends Component
{
    public function render()
    {
        return '<div>{$html}</div>';
    }
}
PHP);
    }

    private function render(string $blade): string
    {
        $file = $this->write('resources/views/livewire-probe-'.md5($blade).'.blade.php', $blade);

        return view()->file($file)->render();
    }
}
