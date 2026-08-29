<?php

declare(strict_types=1);

namespace Switon\Ai\Signal;

use Switon\Ai\Message\UserMessage;
use Switon\Ai\Part\TextPart;

/**
 * User-side signal row; wire role {@see UserMessage::Role}.
 *
 * Guidance: `$name` carries the event, so a one-off needs no subclass — subclass only for fixed
 * fields or a stable label ({@see UserAbortSignal}).
 */
class UserSignal extends \Switon\Ai\Signal
{
    public const string Role = UserMessage::Role;

    /**
     * @param array<string, scalar|null> $fields
     * @param list<TextPart> $parts Model context kept out of the reader line.
     */
    public function __construct(
        string $name = '',
        array $fields = [],
        string $body = '',
        public array $parts = [],
    ) {
        parent::__construct($name, $fields, $body);
    }

    /** Provider adapters read a signal as one text block. */
    public function wire(): array
    {
        $blocks = parent::wire();
        $separator = $this->body === '' ? '' : "\n\n";
        foreach ($this->parts as $part) {
            if ($part->text !== '') {
                $blocks[0]['text'] .= $separator . $part->text;
                $separator = "\n\n";
            }
        }

        return $blocks;
    }

    public function __clone(): void
    {
        foreach ($this->parts as $index => $part) {
            $this->parts[$index] = clone $part;
        }
    }

    /** @param array<string, mixed> $data */
    public static function decode(array $data): static
    {
        $data['parts'] = self::decodeParts($data['parts'] ?? []);

        return parent::decode($data);
    }
}
