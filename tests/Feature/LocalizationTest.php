<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Pharaonic\Laravel\Modulator\Concerns\CanTranslateHelp;
use Pharaonic\Laravel\Modulator\Console\Management\ListCommand;
use Pharaonic\Laravel\Modulator\Data\Diagnostic;
use Pharaonic\Laravel\Modulator\Support\Message;
use Pharaonic\Laravel\Modulator\Tests\Concerns\LocalizationHelpers;
use Pharaonic\Laravel\Modulator\Tests\TestCase;
use Symfony\Component\Console\Input\InputOption;

uses(TestCase::class, LocalizationHelpers::class);

test('english and arabic have the same messages', function () {
    $english = $this->lines('en');
    $arabic = $this->lines('ar');

    $this->assertSame(array_keys($english), array_keys($arabic));

    foreach ($english as $pattern => $line) {
        $this->assertSame($pattern, $line);
        $this->assertNotSame('', $arabic[$pattern], $pattern);
    }
});

test('every translation takes the arguments of its english pattern', function () {
    foreach ($this->lines('ar') as $pattern => $translation) {
        preg_match_all('/%(?:\d+\$)?[sd]/', $pattern, $matches);
        $arguments = array_fill(0, count($matches[0]), '7');

        $this->assertSame(
            substr_count(vsprintf($pattern, $arguments), '7'),
            substr_count(vsprintf($translation, $arguments), '7'),
            $pattern
        );
    }
});

test('every message of the package is translated', function () {
    $english = $this->lines('en');
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src'));

    foreach ($files as $file) {
        if (substr((string) $file, -4) !== '.php') {
            continue;
        }

        $tokens = token_get_all((string) file_get_contents((string) $file));

        foreach ($tokens as $i => $token) {
            if (! is_array($token) || $token[1] !== 'Message' || ($tokens[$i + 1][1] ?? null) !== '::' || ! in_array($tokens[$i + 2][1] ?? null, ['format', 'of'], true)) {
                continue;
            }

            $j = $i + 4;

            while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                $j++;
            }

            if (is_array($tokens[$j]) && $tokens[$j][0] === T_CONSTANT_ENCAPSED_STRING) {
                // The token is a single PHP string literal from the package source; eval only decodes its escapes.
                $pattern = eval('return '.$tokens[$j][1].';');

                if ($pattern !== '%s') {
                    $this->assertArrayHasKey($pattern, $english, $file.':'.$token[2]);
                }
            }
        }
    }

    foreach (Artisan::all() as $name => $command) {
        if (strpos($name, 'module:') !== 0) {
            continue;
        }

        $this->assertArrayHasKey($command->getDescription(), $english, $name);

        foreach ($command->getDefinition()->getArguments() as $argument) {
            $this->assertArrayHasKey($argument->getDescription(), $english, $name.' '.$argument->getName());
        }

        foreach ($command->getDefinition()->getOptions() as $option) {
            $this->assertArrayHasKey($option->getDescription(), $english, $name.' --'.$option->getName());
        }
    }
});

test('command output follows the locale', function () {
    $this->assertStringContainsString('No modules found. Create one with module:make.', $this->command('module:list')[1]);

    $this->app->setLocale('ar');

    $this->assertStringContainsString('لم يُعثر على وحدات. أنشئ واحدة بالأمر module:make.', $this->command('module:list')[1]);
});

test('command help follows the locale', function () {
    $this->app->setLocale('ar');
    $command = $this->app->make(ListCommand::class);

    $this->assertSame('عرض كل وحدة مع حالتها ومصدرها', $command->getDescription());
});

test('exceptions follow the locale', function () {
    $this->app->setLocale('ar');

    try {
        module_path('Ghost');
        $this->fail('No exception.');
    } catch (InvalidArgumentException $e) {
        $this->assertSame('الوحدة [Ghost] غير موجودة.', $e->getMessage());
    }
});

test('kept messages are rendered in the current locale', function () {
    // A diagnostic read back from the module manifest, then a locale switch in the same process (a worker).
    $diagnostic = Diagnostic::fromArray(Diagnostic::error(Message::of('Module [%s] does not exist.', 'Shop'))->toArray());
    $this->assertSame('Module [Shop] does not exist.', $diagnostic->message());

    $this->app->setLocale('ar');
    $this->assertSame('الوحدة [Shop] غير موجودة.', $diagnostic->message());

    $this->app->setLocale('en');
    $this->write($this->base.'/Modules/Shop/app/.gitkeep');
    $this->reload(['disabled' => ['Shop']]);
    $module = $this->registry()->find('Shop');
    $this->assertNotNull($module);
    $this->assertSame('Disabled in configuration (pharaonic.modulator.disabled).', $module->disabledReason());

    $this->app->setLocale('ar');
    $this->assertSame('معطّلة في الإعدادات (pharaonic.modulator.disabled).', $module->disabledReason());
});

test('an unknown locale falls back to english', function () {
    $this->app->setLocale('fr');

    $this->assertSame('Module [Shop] does not exist.', Message::format('Module [%s] does not exist.', 'Shop'));
});

test('the application can override a message', function () {
    $this->write(lang_path().'/vendor/modulator/ar/messages.php', "<?php\n\nreturn ['Module [%s] does not exist.' => 'لا توجد وحدة باسم %s'];\n");
    $this->reload();
    $this->app->setLocale('ar');

    $this->assertSame('لا توجد وحدة باسم Shop', Message::format('Module [%s] does not exist.', 'Shop'));
    $this->assertSame('الوحدة [Shop] ليس لديها مسارات.', Message::format('Module [%s] has no routes.', 'Shop'));
});

test('the translations are published', function () {
    foreach (['pharaonic', 'laravel-modulator', 'pharaonic-translations', 'modulator-translations'] as $tag) {
        $this->assertSame(0, $this->command('vendor:publish', ['--tag' => $tag, '--force' => true])[0]);
        $this->assertFileExists(lang_path().'/vendor/modulator/ar/messages.php', $tag);
        $this->assertFileExists(lang_path().'/vendor/modulator/en/messages.php', $tag);
        \Pharaonic\Laravel\Modulator\Support\SafeFilesystem::deleteDirectory(lang_path().'/vendor');
    }
});

test('translating the help keeps negatable options', function () {
    $command = new class extends Command
    {
        use CanTranslateHelp;

        /**
         * @var string
         */
        protected $name = 'module:probe';

        /**
         * @return list<array{0: string, 1: null, 2: int, 3: string}>
         */
        protected function getOptions(): array
        {
            return [['color', null, InputOption::VALUE_NEGATABLE, 'Use colors']];
        }

        public function handle(): int
        {
            return 0;
        }
    };

    $this->assertTrue($command->getDefinition()->getOption('color')->isNegatable());
    $this->assertTrue($command->getDefinition()->hasNegation('no-color'));
});
