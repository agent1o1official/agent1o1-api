<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\Contracts\RedactsSecrets;
use Agent1o1\Toolbox\Runs\DescribesFailures;
use Throwable;

/**
 * The one way a failure is put into words for members, wherever it is
 * stored: a chat turn, an eval, a grading, a reflection. The SDK's own
 * messages become a plain reason (`MemberErrorMessage`, so the supplier is
 * never named) and any platform secret left in the text is redacted
 * (`RedactsSecrets`).
 */
final class FailureMessage implements DescribesFailures
{
    public static function for(Throwable $e): string
    {
        return app(RedactsSecrets::class)->redact(MemberErrorMessage::for($e));
    }

    public function describe(Throwable $e): string
    {
        return self::for($e);
    }
}
