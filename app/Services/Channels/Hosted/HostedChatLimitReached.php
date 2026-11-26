<?php

namespace App\Services\Channels\Hosted;

use RuntimeException;

/**
 * A visitor's message was refused for a limit: the page's daily share, or
 * how long one conversation may run.
 */
class HostedChatLimitReached extends RuntimeException
{
    public static function page(): self
    {
        return new self('This page has answered all it can for today. Please come back tomorrow.');
    }

    public static function month(): self
    {
        return new self('This page has answered all it can for this month. Please come back later.');
    }

    public static function conversation(): self
    {
        return new self('This conversation has reached its length limit. Start a new one to keep going.');
    }

    public static function files(): self
    {
        return new self('This conversation has all the files it can take. Send your message without them, or start a new one.');
    }
}
