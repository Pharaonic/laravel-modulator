<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Support\ModuleSelection;
use Pharaonic\Laravel\Modulator\Tests\Concerns\ModuleSelectionHelpers;
use Pharaonic\Laravel\Modulator\Tests\Unit\FilesystemTestCase;

uses(FilesystemTestCase::class, ModuleSelectionHelpers::class);

beforeEach(function () {
    $this->ci = getenv('CI');
});

afterEach(function () {
    putenv($this->ci === false ? 'CI' : 'CI='.$this->ci);
});

test('it keeps the selection per user outside version control', function () {
    $context = new ModuleSelection($this->base);

    $this->assertNull($context->get());

    $context->set('Shop/Orders');

    $this->assertSame('Shop/Orders', (new ModuleSelection($this->base))->get());
    $this->assertFileExists($this->base.'/framework/modulator/.gitignore');
    $this->assertCount(1, glob($this->base.'/framework/modulator/context/*.json') ?: []);

    $this->assertTrue($context->clear());
    $this->assertNull($context->get());
});

test('it is trusted only on interactive consoles outside ci and production', function () {
    putenv('CI');
    $this->assertTrue(ModuleSelection::isTrusted(true, false));
    $this->assertFalse(ModuleSelection::isTrusted(false, false));
    $this->assertFalse(ModuleSelection::isTrusted(true, true));

    putenv('CI=true');
    $this->assertFalse(ModuleSelection::isTrusted(true, false));

    putenv('CI=false');
    $this->assertTrue(ModuleSelection::isTrusted(true, false));
});
