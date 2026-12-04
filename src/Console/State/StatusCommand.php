<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\State;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Modulator\Concerns\CanResolveModules;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Support\Identity;
use Pharaonic\Laravel\Modulator\Support\Message;

final class StatusCommand extends Command
{
    use CanResolveModules;
    use CanTranslateHelp;

    /**
     * @var string
     */
    protected $signature = 'module:status
                            {module? : Show one module and why it has its state}';

    /**
     * @var string
     */
    protected $description = 'Show the configured and effective state of the modules';

    public function handle(): int
    {
        $registry = $this->registry();
        $id = $this->argument('module');

        if (! is_string($id) || $id === '') {
            $rows = [];

            foreach ($registry->all() as $module) {
                $rows[] = [
                    $module->id(),
                    $registry->isDisabledInConfig($module->id()) ? Message::format('disabled') : Message::format('enabled'),
                    $module->isEnabled() ? Message::format('enabled') : Message::format('disabled'),
                    (string) $module->disabledReason(),
                ];
            }

            if ($rows === []) {
                $this->line(Message::format('No modules found.'));
            } else {
                $this->table([Message::format('Module'), Message::format('Configured'), Message::format('Effective'), Message::format('Reason')], $rows);
            }

            return 0;
        }

        $module = $this->resolveModule($id);

        if ($module === null) {
            return 1;
        }

        $this->line(Message::format('Module:     %s', $module->id()));
        $this->line(Message::format('Configured: %s', $registry->isDisabledInConfig($module->id()) ? Message::format('disabled (listed in pharaonic.modulator.disabled)') : Message::format('enabled')));
        $this->line(Message::format('Effective:  %s', $module->isEnabled() ? Message::format('enabled') : Message::format('disabled')));

        foreach ($registry->explain($module->id()) as $i => $step) {
            $this->line(sprintf('%s%s: %s', str_repeat('  ', $i + 1), $step['module'], $step['reason']));
        }

        if ($module->parent() !== null) {
            $this->line(Message::format('Parent:     %s', $module->parent()));
        }

        if ($module->dependencies() !== []) {
            $this->line(Message::format('Needs:      %s', implode(', ', $module->dependencies())));
        }

        $dependents = $registry->dependents($module->id());

        if ($dependents !== []) {
            $this->line(Message::format('Needed by:  %s', implode(', ', $dependents)));
        }

        $children = $module->children();

        if ($children !== []) {
            $this->line(Message::format('Children:   %s', implode(', ', array_map(static function (string $child): string {
                return Identity::name($child);
            }, $children))));
        }

        return 0;
    }
}
