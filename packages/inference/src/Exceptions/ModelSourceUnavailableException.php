<?php

namespace Agent1o1\Inference\Exceptions;

use Agent1o1\Inference\Enums\ModelSourceUnavailable;

/**
 * The workspace chose one source for a model and asked for that source
 * only (`strict`), and it can't run right now. Named by its member-facing
 * label, never by the supplier behind it. Handled like
 * `OwnAiKeyRequiredException`: a 422 response, and a queued turn fails with
 * this message.
 */
class ModelSourceUnavailableException extends OwnAiKeyRequiredException
{
    public ?ModelSourceUnavailable $reason = null;

    public static function for(string $label, ModelSourceUnavailable $reason): self
    {
        $exception = new self("{$label} can't run this model right now: {$reason->message()} Switch it to Automatic, or pick another source.");
        $exception->reason = $reason;

        return $exception;
    }
}
