<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\State;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Modulator\Concerns\CanResolveModules;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Support\Identity;
use Pharaonic\Laravel\Modulator\Support\Message;
use Pharaonic\Laravel\Modulator\Support\ModuleSelection;

final class CurrentCommand extends Command
{
    use CanResolveModules;
    use CanTranslateHelp;

    /**
     * @var string
     */
    protected $signature = 'module:current';

    /**
     * @var string
     */
    protected $description = 'Show the module selected with module:use';

    public function handle(): int
    {
        $id = $this->moduleContext()->get();

        if ($id === null) {
            $this->line(Message::format('No module is selected. Select one with module:use.'));

            return 0;
        }

        $module = Identity::isValid($id) ? $this->registry()->find($id) : null;

        if ($module === null) {
            $this->error(Message::format('The selected module [%s] no longer exists. Select another one with module:use, or clear it with module:use --clear.', $id));

            return 1;
        }

        $this->line($module->id());

        if (! $module->isEnabled()) {
            $this->warn(Message::format('The module is disabled: %s', (string) $module->disabledReason()));
        }

        if (! ModuleSelection::isTrusted($this->input->isInteractive(), $this->laravel->environment() === 'production')) {
            $this->warn(Message::format('This console is not interactive, in CI or in production: commands ignore the selection here.'));
        }

        return 0;
    }
}
