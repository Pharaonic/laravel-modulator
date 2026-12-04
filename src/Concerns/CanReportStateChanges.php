<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Concerns;

use Illuminate\Foundation\Application as FoundationApplication;
use Pharaonic\Laravel\Modulator\Support\Message;

/**
 * What to tell after module:enable or module:disable changed the config file.
 *
 * @internal
 *
 * @mixin \Illuminate\Console\Command
 */
trait CanReportStateChanges
{
    use CanAdviseRestart;

    protected function reportStateChange(bool $published): void
    {
        if ($published) {
            $this->line(Message::format('Published the configuration to [%s].', $this->laravel->configPath('pharaonic'.DIRECTORY_SEPARATOR.'modulator.php')));
        }

        $this->line(Message::format('Takes effect the next time the application boots.'));
        $this->adviseRestart();

        if ($this->laravel instanceof FoundationApplication && $this->laravel->configurationIsCached()) {
            $this->warn(Message::format('The configuration is cached, so the application keeps the old state until you run "php artisan config:cache" again.'));
        }
    }
}
