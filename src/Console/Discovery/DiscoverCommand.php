<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\Discovery;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Pharaonic\Laravel\Modulator\Concerns\CanReportDiagnostics;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Discovery\Manifest;
use Pharaonic\Laravel\Modulator\ModuleRegistry;
use Pharaonic\Laravel\Modulator\Support\Message;
use Throwable;

final class DiscoverCommand extends Command
{
    use CanReportDiagnostics;
    use CanTranslateHelp;

    /**
     * @var string
     */
    protected $signature = 'module:discover';

    /**
     * @var string
     */
    protected $description = 'Discover the modules of every pool and rebuild the module manifest';

    public function handle(Manifest $manifest, Repository $config): int
    {
        try {
            $data = $manifest->rebuild();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }

        $registry = ModuleRegistry::fromManifest($data, $config->get('pharaonic.modulator.disabled', []));
        $rows = [];

        foreach ($registry->all() as $module) {
            $rows[] = [$module->id(), $module->pool(), $module->isEnabled() ? Message::format('enabled') : Message::format('disabled')];
        }

        if ($rows === []) {
            $this->line(Message::format('No modules found.'));
        } else {
            $this->table([Message::format('Module'), Message::format('Pool'), Message::format('Status')], $rows);
        }

        $this->reportDiagnostics($registry->diagnostics());
        $this->info(Message::format('Module manifest written to %s.', $manifest->path()));

        return 0;
    }
}
