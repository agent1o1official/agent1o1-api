<?php

namespace App\Services\Ai\Access;

use App\Services\Secrets\PlatformSecrets;
use Throwable;

/**
 * The one way a failure is put into words for members, wherever it is
 * stored: a chat turn, an eval, a grading, a reflection. The SDK's own
 * messages become a plain reason (`MemberErrorMessage`, so the supplier is
 * never named) and any platform secret left in the text is redacted
 * (`PlatformSecrets`).
 */
final class FailureMessage
{
    public static function for(Throwable $e): string
    {
        return app(PlatformSecrets::class)->redact(MemberErrorMessage::for($e));
    }
}
