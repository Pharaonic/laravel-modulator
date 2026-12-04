<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\Management;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Pharaonic\Laravel\Modulator\Actions\DeleteModule;
use Pharaonic\Laravel\Modulator\Concerns\CanAdviseRestart;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Support\Identity;
use Pharaonic\Laravel\Modulator\Support\Message;
use RuntimeException;

final class DeleteCommand extends Command
{
    use CanAdviseRestart;
    use CanTranslateHelp;

    /**
     * @var string
     */
    protected $signature = 'module:delete
                            {module : The module identity, e.g. Shop or Commerce/Checkout}
                            {--with-children : Also delete the child modules inside it}
                            {--dry-run : Show what would be deleted without deleting}
                            {--force : Delete without asking (for non-interactive, approved runs)}';

    /**
     * @var string
     */
    protected $description = 'Delete an application module directory';

    public function handle(DeleteModule $delete): int
    {
        $id = $this->argument('module');

        try {
            $plan = $delete->plan(Identity::assert(is_string($id) ? $id : ''), (bool) $this->option('with-children'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->error($e->getMessage());

            return 1;
        }

        $this->line(Message::format('Module:   %s', $plan['id']));
        $this->line(Message::format('Path:     %s', $plan['path']));

        if ($plan['children'] !== []) {
            $this->line(Message::format('Children: %s', implode(', ', $plan['children'])));
        }

        if ($plan['replaced']) {
            $this->line(Message::format('Another source provides this module; it becomes active after the deletion.'));
        }

        if ($this->option('dry-run')) {
            $this->info(Message::format('Dry run: nothing was deleted.'));

            return 0;
        }

        if (! $this->confirmed($plan['path'])) {
            return 1;
        }

        try {
            $delete->handle($plan);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return 1;
        }

        $this->info(Message::format('Module [%s] deleted.', $plan['id']));
        $this->adviseRestart();

        if ($plan['disabled']) {
            $this->line(Message::format('[%s] is still listed in pharaonic.modulator.disabled; remove it from config/pharaonic/modulator.php.', $plan['id']));
        }

        return 0;
    }

    private function confirmed(string $path): bool
    {
        if ($this->option('force')) {
            return true;
        }

        if (! $this->input->isInteractive()) {
            $this->error(Message::format('Nothing was deleted. Confirm interactively, or add --force.'));

            return false;
        }

        if ($this->confirm(Message::format('Delete [%s] and everything in it?', $path))) {
            return true;
        }

        $this->line(Message::format('Nothing was deleted.'));

        return false;
    }
}
