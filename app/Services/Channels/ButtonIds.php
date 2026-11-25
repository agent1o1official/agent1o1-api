<?php

namespace App\Services\Channels;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Short ids for buttons on channels that cap how much a button may carry
 * (Discord 100 characters, Telegram 64 bytes, WhatsApp reply ids): the id
 * stands for the sealed value, kept for a week.
 */
class ButtonIds
{
    private const int KEEP_DAYS = 7;

    public function for(string $sealedValue, string $prefix = 'b'): string
    {
        $id = "{$prefix}:".Str::random(32);

        Cache::put($this->key($id), $sealedValue, now()->addDays(self::KEEP_DAYS));

        return $id;
    }

    /**
     * The sealed value `$id` stands for, or null once it has expired.
     */
    public function resolve(string $id): ?string
    {
        $value = Cache::get($this->key($id));

        return is_string($value) ? $value : null;
    }

    private function key(string $id): string
    {
        return "channel-button:{$id}";
    }
}
