<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Modulator\Data;

use Pharaonic\Laravel\Modulator\Support\Message;

/**
 * One discovery, selection or autoload finding.
 *
 * The message keeps its pattern and arguments, so a finding read from the
 * module manifest is shown in the current locale.
 *
 * @internal
 */
final class Diagnostic
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    /**
     * @param  self::ERROR|self::WARNING  $level
     */
    public function __construct(
        public string $level,
        private Message $text,
        public ?string $module = null
    ) {
    }

    public static function error(Message|string $message, ?string $module = null): self
    {
        return new self(self::ERROR, self::text($message), $module);
    }

    public static function warning(Message|string $message, ?string $module = null): self
    {
        return new self(self::WARNING, self::text($message), $module);
    }

    public function isError(): bool
    {
        return $this->level === self::ERROR;
    }

    /**
     * The message, in the current locale.
     */
    public function message(): string
    {
        return $this->text->render();
    }

    /**
     * @return array{level: string, message: string, arguments: list<string|int|float>, module: string|null}
     */
    public function toArray(): array
    {
        return [
            'level' => $this->level,
            'message' => $this->text->pattern(),
            'arguments' => $this->text->arguments(),
            'module' => $this->module,
        ];
    }

    /**
     * @param  array{level: string, message: string, arguments?: list<string|int|float>, module: string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['level'] === self::ERROR ? self::ERROR : self::WARNING,
            Message::fromArray(['pattern' => $data['message'], 'arguments' => $data['arguments'] ?? []]),
            $data['module']
        );
    }

    /**
     * A plain string (an exception message, already rendered) is kept as is.
     */
    private static function text(Message|string $message): Message
    {
        return $message instanceof Message ? $message : Message::of('%s', $message);
    }
}
