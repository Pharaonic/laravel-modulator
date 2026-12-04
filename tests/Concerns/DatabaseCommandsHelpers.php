<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Tests\Concerns;

/**
 * Helpers and state of Feature/Console/DatabaseCommandsTest.php.
 */
trait DatabaseCommandsHelpers
{
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'testing');
    }

    /**
     * Laravel 6 migrations are named classes: every test gets its own names.
     */
    private function migration(string $directory, string $date, string $name, string $table): void
    {
        $name .= '_'.strtolower((string) preg_replace('/[^A-Za-z]/', '', $this->getName(false)));
        $class = \Illuminate\Support\Str::studly($name);

        $this->write($directory.'/'.$date.'_'.$name.'.php', <<<PHP
<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

class {$class} extends Migration
{
    public function up()
    {
        Schema::create('{$table}', function (Blueprint \$table) {
            \$table->increments('id');
            \$table->string('name')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('{$table}');
    }
}
PHP);
    }
}
