<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Pharaonic\Laravel\Modulator\Support\FilamentComponents;

/**
 * Helpers and state of Feature/FilamentTest.php.
 */
trait FilamentHelpers
{
    /**
     * Filament 4 and later: folders discovered, resources written by Filament's own command.
     */
    private function discovers(): bool
    {
        return FilamentComponents::discovers();
    }

    /**
     * The resource the generator writes for a module model, and its list page.
     *
     * @return array{0: string, 1: string}
     */
    private function resource(string $module, string $model): array
    {
        $plural = Str::pluralStudly($model);
        $resources = "Modules\\{$module}\\Filament\\Resources";

        // Filament 4 and later: Resources/Products/ProductResource, its pages beside it.
        if ($this->discovers()) {
            return ["{$resources}\\{$plural}\\{$model}Resource", "{$resources}\\{$plural}\\Pages\\List{$plural}"];
        }

        return ["{$resources}\\{$model}Resource", "{$resources}\\{$model}Resource\\Pages\\List{$plural}"];
    }

    /**
     * A module with a resource (and its pages), a page and a widget, written by the generator.
     */
    private function shop(string $module = 'Shop', string $model = 'Product'): void
    {
        // Filament 3 declares the view static; Filament 4 and later do not.
        $view = $this->discovers() ? 'protected string' : 'protected static string';
        $this->directory('Modules/'.$module.'/app');
        $this->write('Modules/'.$module.'/app/Models/'.$model.'.php', "<?php namespace Modules\\{$module}\\Models; class {$model} extends \\Illuminate\\Database\\Eloquent\\Model {}");
        $this->write('Modules/'.$module.'/app/Filament/Pages/Reports.php', <<<PHP
<?php

namespace Modules\\{$module}\\Filament\\Pages;

use Filament\\Pages\\Page;

class Reports extends Page
{
    {$view} \$view = 'filament-panels::pages.dashboard';
}
PHP);
        $this->write('Modules/'.$module.'/app/Filament/Widgets/Sales.php', <<<PHP
<?php

namespace Modules\\{$module}\\Filament\\Widgets;

use Filament\\Widgets\\Widget;

class Sales extends Widget
{
    {$view} \$view = 'filament-panels::widgets.account-widget';
}
PHP);
        $this->write('Modules/'.$module.'/app/Filament/App/Pages/Inbox.php', <<<PHP
<?php

namespace Modules\\{$module}\\Filament\\App\\Pages;

use Filament\\Pages\\Page;

class Inbox extends Page
{
    {$view} \$view = 'filament-panels::pages.dashboard';
}
PHP);
        $this->write('Modules/'.$module.'/app/Filament/Pages/Base.php', "<?php namespace Modules\\{$module}\\Filament\\Pages; abstract class Base extends \\Filament\\Pages\\Page {}");
        $this->reload();

        [$status, $output] = $this->command('module:make:filament-resource', ['module' => $module, 'name' => $model]);
        $this->assertSame(0, $status, $output);
        $this->reload();
    }
}
