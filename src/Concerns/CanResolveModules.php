<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Concerns;

use Illuminate\Contracts\Config\Repository;
use InvalidArgumentException;
use LogicException;
use Pharaonic\Laravel\Modulator\Discovery\Manifest;
use Pharaonic\Laravel\Modulator\Module;
use Pharaonic\Laravel\Modulator\ModuleRegistry;
use Pharaonic\Laravel\Modulator\Support\Identity;
use Pharaonic\Laravel\Modulator\Support\Message;
use Pharaonic\Laravel\Modulator\Support\ModuleSelection;
use RuntimeException;

/**
 * Module argument resolution for commands.
 *
 * Order: the explicit argument, then the module selected with module:use
 * (interactive consoles outside CI and production only), then an interactive
 * choice; otherwise an error asking for the identity.
 *
 * @internal
 *
 * @mixin \Illuminate\Console\Command
 */
trait CanResolveModules
{
    protected function registry(): ModuleRegistry
    {
        $registry = $this->laravel->make(ModuleRegistry::class);

        if (! $registry instanceof ModuleRegistry) {
            throw new LogicException(Message::format('The module registry is not available.'));
        }

        return $registry;
    }

    protected function moduleContext(): ModuleSelection
    {
        return new ModuleSelection($this->laravel->storagePath());
    }

    /**
     * The module the command targets, or null after printing why there is none.
     *
     * @param  mixed  $argument  The raw module argument.
     */
    protected function resolveModule(mixed $argument): ?Module
    {
        $registry = $this->registry();

        if (is_string($argument) && $argument !== '') {
            return $this->findModule($registry, $argument);
        }

        $trusted = ModuleSelection::isTrusted($this->input->isInteractive(), $this->laravel->environment() === 'production');

        if ($trusted && ($current = $this->moduleContext()->get()) !== null) {
            $module = $this->findModule($registry, $current, Message::format(' Select another one with module:use, or clear it with module:use --clear.'));

            if ($module !== null) {
                $this->line(Message::format('<comment>Module [%s] (selected with module:use).</comment>', $module->id()));
            }

            return $module;
        }

        $ids = array_keys($registry->all());

        if ($trusted && $ids !== []) {
            $choice = $this->choice(Message::format('Which module?'), $ids);

            return is_string($choice) ? $registry->find($choice) : null;
        }

        $this->error($ids === []
            ? Message::format('No modules found. Create one with module:make.')
            : Message::format('Give the module identity, e.g. "Shop" or "Commerce/Checkout". A module selected with module:use is only used on interactive consoles, outside CI and production.'));

        return null;
    }

    /**
     * A module that exists now but did not when the application booted, e.g.
     * one created by module:make earlier in the same process (Artisan::call()).
     */
    private function createdSinceBoot(string $id): ?Module
    {
        $manifest = $this->laravel->make(Manifest::class);
        $config = $this->laravel->make('config');

        if (! $manifest instanceof Manifest || ! $config instanceof Repository) {
            return null;
        }

        try {
            return ModuleRegistry::fromManifest($manifest->fresh(), $config->get('pharaonic.modulator.disabled', []))->find($id);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return null;
        }
    }

    private function findModule(ModuleRegistry $registry, string $id, string $hint = ''): ?Module
    {
        try {
            Identity::assert($id);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage().$hint);

            return null;
        }

        $module = $registry->find($id) ?? $this->createdSinceBoot($id);

        if ($module === null) {
            $this->error(Message::format('Module [%s] does not exist.%s', $id, $hint === '' ? Message::format(' Run module:list to see the modules.') : $hint));
        }

        return $module;
    }
}
