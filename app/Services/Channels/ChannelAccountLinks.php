<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\ChannelConnection;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Links to tie someone's account on a channel (Discord, or Teams when the
 * emails differ) to their account here. The channel hands the person a link
 * naming who they are there; they open it signed in here and confirm. The
 * link is encrypted, expires and works once, so it can only link the person
 * it was made for, to whoever opens it signed in.
 */
class ChannelAccountLinks
{
    public const int VALID_MINUTES = 30;

    public function url(Channel $channel, ChannelConnection&Model $connection, string $externalUserId, ?string $displayName = null): string
    {
        $token = Crypt::encryptString((string) json_encode([
            'channel' => $channel->value,
            'type' => $connection->getMorphClass(),
            'id' => $connection->getKey(),
            'user' => $externalUserId,
            'name' => $displayName,
            'expires' => now()->addMinutes(self::VALID_MINUTES)->getTimestamp(),
        ]));

        return config('app.frontend_url').'/link-account?'.http_build_query(['token' => $token]);
    }

    /**
     * Uses the link up: false when it was used already. A link confirms
     * one account once, so one passed around can't be confirmed again.
     */
    public function claim(string $token): bool
    {
        return Cache::add($this->claimKey($token), true, now()->addMinutes(self::VALID_MINUTES + 1));
    }

    /**
     * Gives a claimed link back when it couldn't link anything, so it can
     * be confirmed again once whatever stood in the way is sorted out.
     */
    public function release(string $token): void
    {
        Cache::forget($this->claimKey($token));
    }

    private function claimKey(string $token): string
    {
        return 'channel-account-link:'.hash('sha256', $token);
    }

    /**
     * What a link names, or null when it is not one of ours or has expired.
     *
     * @return array{channel: Channel, connection: ChannelConnection&Model, external_user_id: string, display_name: string|null}|null
     */
    public function open(string $token): ?array
    {
        try {
            $link = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($link) || ($link['expires'] ?? 0) < time() || ! isset($link['channel'], $link['type'], $link['id'], $link['user'])) {
            return null;
        }

        $class = Relation::getMorphedModel((string) $link['type']);
        $connection = $class === null ? null : $class::query()->find($link['id']);
        $channel = Channel::tryFrom((string) $link['channel']);

        if (! $connection instanceof ChannelConnection || $channel === null) {
            return null;
        }

        return [
            'channel' => $channel,
            'connection' => $connection,
            'external_user_id' => (string) $link['user'],
            'display_name' => isset($link['name']) ? (string) $link['name'] : null,
        ];
    }
}
