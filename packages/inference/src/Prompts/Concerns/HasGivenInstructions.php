<?php

namespace Agent1o1\Inference\Prompts\Concerns;

/**
 * For an agent whose instructions are composed by its caller and handed in
 * whole (an assistant's briefing or inbox settings, say) rather than fixed
 * in the class.
 */
trait HasGivenInstructions
{
    public function __construct(private readonly string $instructions) {}

    public function instructions(): string
    {
        return $this->instructions;
    }
}
