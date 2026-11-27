<?php

namespace App\Enums\Channels;

/**
 * A small label shown on a channel in the app, until `badge_until`.
 */
enum ChannelBadge: string
{
    case New = 'new';
    case Beta = 'beta';
    case Popular = 'popular';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Beta => 'Beta',
            self::Popular => 'Popular',
        };
    }
}
