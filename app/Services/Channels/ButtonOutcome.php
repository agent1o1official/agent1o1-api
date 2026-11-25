<?php

namespace App\Services\Channels;

/**
 * What became of a button click: `settled` (it was decided; the buttons
 * give way to `text`, and the message keeps its text unless `keepMessage`
 * is false) or refused (only the clicker is told `text`).
 */
final readonly class ButtonOutcome
{
    private function __construct(
        public bool $settled,
        public string $text,
        public bool $keepMessage = true,
    ) {}

    public static function settled(string $text, bool $keepMessage = true): self
    {
        return new self(true, $text, $keepMessage);
    }

    public static function refused(string $text): self
    {
        return new self(false, $text);
    }
}
