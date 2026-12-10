<?php

namespace Agent1o1\Inference\Contracts;

/**
 * Scrubs the platform's own credentials out of text a workspace can read,
 * such as a provider's error message, before it is stored or shown.
 */
interface RedactsSecrets
{
    /**
     * The text with every platform credential and anything key-shaped
     * replaced by a placeholder.
     *
     * @param  array<int, string>  $extraValues  other plaintext to scrub too, such as the workspace secrets a step used
     */
    public function redact(?string $text, array $extraValues = []): string;
}
