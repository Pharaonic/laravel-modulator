## Configuration

The configuration lives under `pharaonic.modulator` (published to `config/pharaonic/modulator.php`).

```php title="config/pharaonic/modulator.php"
return [
    'disabled' => [
        // 'Shop/Orders',
    ],

    'pools' => [
        'local' => [
            'path' => base_path('Modules'),
            'namespace' => 'Modules',
            'priority' => 100,
        ],
        'app' => [
            'path' => app_path('Modules'),
            'namespace' => 'App\\Modules',
            'priority' => 90,
            'legacy' => true,
        ],
    ],

    'discovery' => [
        'cache' => true,
    ],

    'generation' => [
        'pool' => 'local',
        'stubs' => null,
    ],

    'vite' => [
        'entries' => ['resources/css/app.css', 'resources/js/app.js'],
    ],
];
```

| Key | Default | Description |
| --- | --- | --- |
| `disabled` | `[]` | Module identities to disable. Every other discovered module is enabled. Keep it a plain list of strings so `module:enable` / `module:disable` can edit it. |
| `pools` | `local`, `app` | Directories that hold modules. Each pool has a `path`, a `namespace` root, a `priority`, and optionally `legacy => true` (1.x layout). A pool may also be the class name of a `Pharaonic\Laravel\Modulator\Contracts\Pool`. |
| `discovery.cache` | `true` | Keep the discovery result in `bootstrap/cache/modulator.php`. |
| `generation.pool` | `local` | The pool `module:make` and `module:publish` write to. It must be an application pool with the `app/` layout. |
| `generation.stubs` | `null` | A directory of stubs that replace the package stubs with the same name. When `null`, `stubs/modulator` is used if it exists. |
| `vite.entries` | `['resources/css/app.css', 'resources/js/app.js']` | The Vite entry points of a module, relative to it. The ones that exist are listed by `module:vite` and rendered by `@moduleVite('Shop')`. |

:::info
A pool namespace is the namespace root of its modules: `Modules/Shop/app/Models/Product.php` in the `local` pool is `Modules\Shop\Models\Product`. `app/` never appears in the namespace.
:::

### Custom Pool Classes

A class implementing `Contracts\Pool` provides a pool whose path is computed at runtime, for example per tenant:

```php title="app/Modules/TenantPool.php"
use Pharaonic\Laravel\Modulator\Contracts\Pool;

final class TenantPool implements Pool
{
    public function name(): string { return 'tenant'; }
    public function priority(): int { return 80; }
    public function path(): string { return storage_path('tenant/modules'); }
    public function namespace(): string { return 'Tenant\\Modules'; }
    public function package(): ?string { return null; }
}
```

```php title="config/pharaonic/modulator.php"
'pools' => [
    // ...
    'tenant' => App\Modules\TenantPool::class,
],
```

### Translations

Every message of the package (command output, command help, errors and `module:doctor` findings) is translated through Laravel's translator, in English and Arabic, and follows the application locale. Publish the files to change a message or add a language:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=modulator-translations
```

They are copied to `lang/vendor/modulator/<locale>/messages.php`. Each key is the English message and each value its translation; `%s` and `%d` are the values filled in, in order (use `%1$s`, `%2$s` to change their order):

```php title="lang/vendor/modulator/ar/messages.php"
return [
    'Module [%s] does not exist.' => 'الوحدة [%s] غير موجودة.',
];
```

A message missing from a locale falls back to the application's fallback locale, then to English. Command help is translated when Artisan builds the commands, in the locale of that moment.
