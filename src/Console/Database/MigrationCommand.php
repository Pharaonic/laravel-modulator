<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\Database;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Modulator\Concerns\CanResolveModules;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Support\Message;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

/**
 * The base of module:migrate, module:migrate:rollback, module:migrate:status,
 * module:migrate:reset and module:migrate:refresh.
 *
 * Each runs Laravel's own command limited to the module's
 * database/migrations (--path). Migrations of every module and of the
 * application share Laravel's migration table and batches: a rollback only
 * reverts this module's migrations of the last batch (or of the last
 * --step migrations), and foreign keys between modules are not followed.
 *
 * @internal
 */
abstract class MigrationCommand extends Command
{
    use CanTranslateHelp;
    use CanResolveModules;

    /**
     * Laravel's command, e.g. "migrate:rollback".
     */
    protected string $command = '';

    /**
     * The options forwarded to it: database, force, pretend, seed, seeder, step.
     *
     * @var list<string>
     */
    protected array $forward = [];

    public function handle(): int
    {
        $module = $this->resolveModule($this->argument('module'));

        if ($module === null) {
            return 1;
        }

        $path = $module->path('database/migrations');

        if (! is_dir($path)) {
            $this->line(Message::format('Module [%s] has no database/migrations directory.', $module->id()));

            return 0;
        }

        $parameters = ['--path' => [$path], '--realpath' => true];

        foreach ($this->forward as $option) {
            $value = $this->option($option);

            if (! in_array($option, ['seed', 'seeder'], true) && $value !== null && $value !== false) {
                $parameters['--'.$option] = $value;
            }
        }

        $status = $this->call($this->command, $parameters);

        $seeder = in_array('seeder', $this->forward, true) ? $this->option('seeder') : null;
        $seeder = is_string($seeder) && $seeder !== '' ? $seeder : null;

        if ($status === 0 && in_array('seed', $this->forward, true) && ($this->option('seed') || $seeder !== null)) {
            $status = $this->call('module:seed', array_filter([
                'module' => $module->id(),
                '--class' => $seeder,
                '--database' => $this->option('database'),
                '--force' => (bool) $this->option('force'),
            ]));
        }

        return $status;
    }

    /**
     * @return array<int, array{0: string, 1: int, 2: string}>
     */
    protected function getArguments(): array
    {
        return [['module', InputArgument::OPTIONAL, 'The module identity, e.g. Shop or Commerce/Checkout']];
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: int, 3: string}>
     */
    protected function getOptions(): array
    {
        $definitions = [
            'database' => ['database', null, InputOption::VALUE_REQUIRED, 'The database connection to use'],
            'force' => ['force', null, InputOption::VALUE_NONE, 'Force the operation to run when in production'],
            'pretend' => ['pretend', null, InputOption::VALUE_NONE, 'Dump the SQL queries that would be run'],
            'seed' => ['seed', null, InputOption::VALUE_NONE, 'Run the module seeder afterwards'],
            'seeder' => ['seeder', null, InputOption::VALUE_REQUIRED, 'The seeder class to run afterwards (implies --seed), as module:seed --class takes it'],
            'step' => $this->command === 'migrate'
                ? ['step', null, InputOption::VALUE_NONE, 'Run each migration in its own batch, so it can be rolled back alone']
                : ['step', null, InputOption::VALUE_REQUIRED, 'The number of migrations to roll back'],
        ];

        $options = [];

        foreach ($this->forward as $option) {
            $options[] = $definitions[$option];
        }

        return $options;
    }
}
