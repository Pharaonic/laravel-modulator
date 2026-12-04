<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\Discovery;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Discovery\Manifest;
use Pharaonic\Laravel\Modulator\Support\Message;

final class ClearCommand extends Command
{
    use CanTranslateHelp;

    /**
     * @var string
     */
    protected $signature = 'module:clear';

    /**
     * @var string
     */
    protected $description = 'Remove the module manifest';

    public function handle(Manifest $manifest): int
    {
        $this->info($manifest->clear() ? Message::format('Module manifest removed.') : Message::format('No module manifest to remove.'));

        return 0;
    }
}
