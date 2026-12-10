<?php

namespace Agent1o1\Inference\Access;

use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Exceptions\StreamErrorException;
use Throwable;

/**
 * What a member is told when a model call fails inside the AI SDK. The
 * SDK's own messages name the supplier the platform used ("OpenRouter rate
 * limited…") and sometimes its endpoint, which members must never see, so
 * they are replaced by a plain reason. Every other error (ours, a
 * connector's) is kept as it was.
 */
final class MemberErrorMessage
{
    public static function for(Throwable $e): string
    {
        return match (true) {
            $e instanceof RateLimitedException, $e instanceof ProviderOverloadedException => 'The model is busy right now. Try again in a moment.',
            $e instanceof ProviderConnectionException => "The model couldn't be reached. Try again in a moment.",
            $e instanceof InvalidApiKeyException => 'The key behind this model was refused. Pick another model or source, or ask an admin to check the provider key.',
            $e instanceof InsufficientCreditsException => 'The account behind this model is out of credit. Try again later, or pick another source.',
            $e instanceof StreamErrorException => 'The model returned an error. Try again, or pick another model or source.',
            default => $e->getMessage(),
        };
    }
}
