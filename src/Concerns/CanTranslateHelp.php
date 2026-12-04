<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Concerns;

use Pharaonic\Laravel\Modulator\Support\Message;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

/**
 * Translates a command's description and the descriptions of its arguments
 * and options, once the command is built (in the locale of that moment).
 *
 * Laravel sets the description after it parses a signature, and specifies
 * array-defined parameters last, so both hooks see the complete definition.
 *
 * @internal
 *
 * @mixin \Illuminate\Console\Command
 */
trait CanTranslateHelp
{
    public function setDescription(string $description): static
    {
        parent::setDescription(Message::format($description));
        $this->translateDefinition();

        return $this;
    }

    protected function specifyParameters(): void
    {
        parent::specifyParameters();
        $this->translateDefinition();
    }

    private function translateDefinition(): void
    {
        $definition = $this->getDefinition();
        $arguments = [];
        $options = [];

        foreach ($definition->getArguments() as $argument) {
            $mode = ($argument->isRequired() ? InputArgument::REQUIRED : InputArgument::OPTIONAL)
                | ($argument->isArray() ? InputArgument::IS_ARRAY : 0);

            $arguments[] = new InputArgument(
                $argument->getName(),
                $mode,
                Message::format($argument->getDescription()),
                $argument->isRequired() ? null : $argument->getDefault()
            );
        }

        foreach ($definition->getOptions() as $option) {
            if ($option->isNegatable()) {
                $mode = InputOption::VALUE_NEGATABLE;
            } elseif (! $option->acceptValue()) {
                $mode = InputOption::VALUE_NONE;
            } else {
                $mode = ($option->isValueRequired() ? InputOption::VALUE_REQUIRED : InputOption::VALUE_OPTIONAL)
                    | ($option->isArray() ? InputOption::VALUE_IS_ARRAY : 0);
            }

            $options[] = new InputOption(
                $option->getName(),
                $option->getShortcut(),
                $mode,
                Message::format($option->getDescription()),
                $option->acceptValue() || $option->isNegatable() ? $option->getDefault() : null
            );
        }

        $definition->setArguments($arguments);
        $definition->setOptions($options);
    }
}
