<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Concerns;

use Pharaonic\Laravel\Modulator\Data\Diagnostic;
use Pharaonic\Laravel\Modulator\Support\Message;

/**
 * @internal
 */
trait CanReportDiagnostics
{
    /**
     * Print the diagnostics and return how many are errors.
     *
     * @param  list<Diagnostic>  $diagnostics
     */
    protected function reportDiagnostics(array $diagnostics): int
    {
        $errors = 0;

        foreach ($diagnostics as $diagnostic) {
            if ($diagnostic->isError()) {
                $errors++;
                $this->error(Message::format('  ERROR  %s', $diagnostic->message()));
            } else {
                $this->warn(Message::format('  WARN   %s', $diagnostic->message()));
            }
        }

        return $errors;
    }
}
