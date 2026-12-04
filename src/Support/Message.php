<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator;
use ValueError;

/**
 * A package-owned message: an English sprintf pattern and its arguments,
 * translated through Laravel's translator when it is rendered.
 *
 * The English pattern is the key in the "modulator::messages" translation
 * group (resources/lang/<locale>/messages.php). A pattern missing from the
 * current locale falls back to the application's fallback locale, then to the
 * English pattern itself. Messages kept for later (diagnostics in the module
 * manifest, the reason a module is disabled) keep the pattern and arguments,
 * so they are rendered in the locale of the moment, not of the moment they
 * were created.
 *
 * @internal
 */
final class Message
{
    public const TRANSLATION_NAMESPACE = 'modulator';

    public const GROUP = 'messages';

    /**
     * @param  list<string|int|float>  $arguments
     */
    private function __construct(
        private string $pattern,
        private array $arguments
    ) {}

    /**
     * A message rendered later.
     */
    public static function of(string $pattern, string|int|float ...$arguments): self
    {
        return new self($pattern, array_values($arguments));
    }

    /**
     * A message rendered now, in the current locale.
     */
    public static function format(string $pattern, string|int|float ...$arguments): string
    {
        return self::of($pattern, ...$arguments)->render();
    }

    /**
     * The directory holding the package translations.
     */
    public static function path(): string
    {
        return dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'lang';
    }

    public function pattern(): string
    {
        return $this->pattern;
    }

    /**
     * @return list<string|int|float>
     */
    public function arguments(): array
    {
        return $this->arguments;
    }

    public function render(): string
    {
        $pattern = self::translate($this->pattern);

        if ($this->arguments === []) {
            return $pattern;
        }

        try {
            return vsprintf($pattern, $this->arguments);
        } catch (ValueError $e) {
            // A translation with a broken placeholder must not hide the message.
            return vsprintf($this->pattern, $this->arguments);
        }
    }

    /**
     * @return array{pattern: string, arguments: list<string|int|float>}
     */
    public function toArray(): array
    {
        return ['pattern' => $this->pattern, 'arguments' => $this->arguments];
    }

    /**
     * @param  array{pattern: string, arguments: list<string|int|float>}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['pattern'], $data['arguments']);
    }

    public function __toString(): string
    {
        return $this->render();
    }

    private static function translate(string $pattern): string
    {
        $container = Container::getInstance();

        if (! $container->bound('translator')) {
            return $pattern;
        }

        $translator = $container->make('translator');

        if (! $translator instanceof Translator) {
            return $pattern;
        }

        $lines = $translator->get(self::TRANSLATION_NAMESPACE.'::'.self::GROUP);

        if (is_array($lines) && isset($lines[$pattern]) && is_string($lines[$pattern]) && $lines[$pattern] !== '') {
            return $lines[$pattern];
        }

        return $pattern;
    }
}
