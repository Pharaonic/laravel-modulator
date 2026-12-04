<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Console\Management;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Modulator\Concerns\CanResolveModules;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Support\Message;
use Pharaonic\Laravel\Modulator\Support\SafeFilesystem;

final class ListCommand extends Command
{
    use CanResolveModules;
    use CanTranslateHelp;

    /**
     * @var string
     */
    protected $signature = 'module:list';

    /**
     * @var string
     */
    protected $description = 'List every module with its status and source';

    public function handle(): int
    {
        $rows = [];

        foreach ($this->registry()->all() as $module) {
            $rows[] = [
                $module->id(),
                $module->isEnabled() ? Message::format('enabled') : Message::format('disabled'),
                $module->pool(),
                $module->package() ?? '-',
                $this->relative($module->path()),
            ];
        }

        if ($rows === []) {
            $this->line(Message::format('No modules found. Create one with module:make.'));

            return 0;
        }

        $this->table([Message::format('Module'), Message::format('Status'), Message::format('Pool'), Message::format('Package'), Message::format('Path')], $rows);

        return 0;
    }

    private function relative(string $path): string
    {
        return SafeFilesystem::relative($path, $this->laravel->basePath());
    }
}
