<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Support\ConfigEditor;
use Pharaonic\Laravel\Modulator\Tests\Concerns\ConfigEditorHelpers;

uses(ConfigEditorHelpers::class);

beforeEach(function () {
    $this->editor = new ConfigEditor;
});

test('it adds to the published default and keeps everything else', function () {
    $code = (string) file_get_contents(__DIR__.'/../../../config/modulator.php');
    $edited = $this->editor->add($code, 'Shop/Orders');

    $this->assertSame(['Shop/Orders'], $this->editor->read($edited));
    $this->assertStringContainsString("        // 'Analytics',\n        'Shop/Orders',\n    ],", $edited);
    // Only the new line differs.
    $this->assertSame($code, str_replace("        'Shop/Orders',\n", '', $edited));

    $removed = $this->editor->remove($edited, 'Shop/Orders');
    $this->assertSame($code, $removed);
});

test('it edits multiline lists with or without a trailing comma', function () {
    $code = "<?php\n\nreturn [\n    'disabled' => [\n        'Blog', // keep\n        'Shop'\n    ],\n    'pools' => [],\n];\n";
    $edited = $this->editor->add($code, 'Analytics');

    $this->assertSame("<?php\n\nreturn [\n    'disabled' => [\n        'Blog', // keep\n        'Shop',\n        'Analytics',\n    ],\n    'pools' => [],\n];\n", $edited);
    $this->assertSame("<?php\n\nreturn [\n    'disabled' => [\n        'Blog', // keep\n        'Analytics',\n    ],\n    'pools' => [],\n];\n", $this->editor->remove($edited, 'Shop'));
});

test('it edits inline lists', function () {
    $this->assertSame("<?php return ['disabled' => ['Shop'], 'x' => 1];", $this->editor->add("<?php return ['disabled' => [], 'x' => 1];", 'Shop'));
    $this->assertSame("<?php return ['disabled' => ['Blog', 'Shop']];", $this->editor->add("<?php return ['disabled' => ['Blog']];", 'Shop'));
    $this->assertSame("<?php return ['disabled' => ['Blog']];", $this->editor->remove("<?php return ['disabled' => ['Blog', 'Shop']];", 'Shop'));
    $this->assertSame("<?php return ['disabled' => ['Shop']];", $this->editor->remove("<?php return ['disabled' => ['Blog', 'Shop']];", 'Blog'));
    $this->assertSame("<?php return array('disabled' => array('Shop'));", $this->editor->add("<?php return array('disabled' => array());", 'Shop'));
});

test('it adds the key when the file has none', function () {
    $edited = $this->editor->add("<?php\n\nreturn [\n    'pools' => [],\n];\n", 'Shop');

    $this->assertSame(['Shop'], $this->editor->read($edited));
    $this->assertStringContainsString("'pools' => [],", $edited);
});

test('adding a listed module or removing an unlisted one changes nothing', function () {
    $code = "<?php return ['disabled' => ['Shop']];";

    $this->assertSame($code, $this->editor->add($code, 'Shop'));
    $this->assertSame($code, $this->editor->remove($code, 'Blog'));
});

test('only the top level key is edited', function () {
    $code = "<?php return ['pools' => ['x' => ['disabled' => ['Nested']]], 'disabled' => ['Shop']];";

    $this->assertSame(['Shop'], $this->editor->read($code));
    $this->assertSame("<?php return ['pools' => ['x' => ['disabled' => ['Nested']]], 'disabled' => ['Shop', 'Blog']];", $this->editor->add($code, 'Blog'));
});

test('computed lists are refused', function (string $code) {
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('cannot be edited safely');

    $this->editor->add($code, 'Shop');
})->with([
    'env' => ["<?php return ['disabled' => explode(',', env('DISABLED', ''))];"],
    'variable' => ["<?php \$d = []; return ['disabled' => \$d];"],
    'keys' => ["<?php return ['disabled' => ['Shop' => true]];"],
    'call inside' => ["<?php return ['disabled' => ['Shop', strtoupper('blog')]];"],
    'spread' => ["<?php return ['disabled' => [...\$x]];"],
]);

test('broken or ambiguous files are refused', function () {
    foreach ([
        '<?php return [',
        "<?php return ['disabled' => [], 'disabled' => []];",
        '<?php return config();',
    ] as $code) {
        try {
            $this->editor->add($code, 'Shop');
            $this->fail('Expected a refusal for: '.$code);
        } catch (RuntimeException $e) {
            $this->assertNotSame('', $e->getMessage());
        }
    }
});
