<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Unit\Support;

use Pharaonic\Laravel\Modulator\Support\ModuleSelection;
use Pharaonic\Laravel\Modulator\Tests\Unit\FilesystemTestCase;

class ModuleSelectionTest extends FilesystemTestCase
{
    /**
     * @var string|false
     */
    private $ci;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ci = getenv('CI');
    }

    protected function tearDown(): void
    {
        putenv($this->ci === false ? 'CI' : 'CI='.$this->ci);

        parent::tearDown();
    }

    public function test_it_keeps_the_selection_per_user_outside_version_control(): void
    {
        $context = new ModuleSelection($this->base);

        $this->assertNull($context->get());

        $context->set('Shop/Orders');

        $this->assertSame('Shop/Orders', (new ModuleSelection($this->base))->get());
        $this->assertFileExists($this->base.'/framework/modulator/.gitignore');
        $this->assertCount(1, glob($this->base.'/framework/modulator/context/*.json') ?: []);

        $this->assertTrue($context->clear());
        $this->assertNull($context->get());
    }

    public function test_it_is_trusted_only_on_interactive_consoles_outside_ci_and_production(): void
    {
        putenv('CI');
        $this->assertTrue(ModuleSelection::isTrusted(true, false));
        $this->assertFalse(ModuleSelection::isTrusted(false, false));
        $this->assertFalse(ModuleSelection::isTrusted(true, true));

        putenv('CI=true');
        $this->assertFalse(ModuleSelection::isTrusted(true, false));

        putenv('CI=false');
        $this->assertTrue(ModuleSelection::isTrusted(true, false));
    }
}
