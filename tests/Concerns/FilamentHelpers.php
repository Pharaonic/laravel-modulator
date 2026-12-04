<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/FilamentTest.php.
 */
trait FilamentHelpers
{
    /**
     * A module with a resource (and its pages), a page and a widget, written by the generator.
     */
    private function shop(string $module = 'Shop', string $model = 'Product'): void
    {
        $this->directory('Modules/'.$module.'/app');
        $this->write('Modules/'.$module.'/app/Models/'.$model.'.php', "<?php namespace Modules\\{$module}\\Models; class {$model} extends \\Illuminate\\Database\\Eloquent\\Model {}");
        $this->write('Modules/'.$module.'/app/Filament/Pages/Reports.php', <<<PHP
<?php

namespace Modules\\{$module}\\Filament\\Pages;

use Filament\\Pages\\Page;

class Reports extends Page
{
    protected static string \$view = 'filament-panels::pages.dashboard';
}
PHP);
        $this->write('Modules/'.$module.'/app/Filament/Widgets/Sales.php', <<<PHP
<?php

namespace Modules\\{$module}\\Filament\\Widgets;

use Filament\\Widgets\\Widget;

class Sales extends Widget
{
    protected static string \$view = 'filament-panels::widgets.account-widget';
}
PHP);
        $this->write('Modules/'.$module.'/app/Filament/App/Pages/Inbox.php', <<<PHP
<?php

namespace Modules\\{$module}\\Filament\\App\\Pages;

use Filament\\Pages\\Page;

class Inbox extends Page
{
    protected static string \$view = 'filament-panels::pages.dashboard';
}
PHP);
        $this->write('Modules/'.$module.'/app/Filament/Pages/Base.php', "<?php namespace Modules\\{$module}\\Filament\\Pages; abstract class Base extends \\Filament\\Pages\\Page {}");
        $this->reload();

        [$status, $output] = $this->command('module:make:filament-resource', ['module' => $module, 'name' => $model]);
        $this->assertSame(0, $status, $output);
        $this->reload();
    }
}
