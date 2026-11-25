<?php

namespace App\Services\Channels;

use App\Contracts\Channels\ChannelAdapter;
use App\Models\Channels\ChannelIdentity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Who sent a message: the member whose verified email matches the sender's
 * on the channel. Looked up once and cached on `channel_identities`, then
 * refreshed daily (someone may sign up, or change their Slack email), and
 * sooner for a sender who wasn't a member yet.
 */
class ChannelIdentities
{
    public const int REFRESH_HOURS = 24;

    public const int UNMATCHED_REFRESH_MINUTES = 10;

    public function resolve(InboundMessage $message, ChannelAdapter $adapter): ChannelIdentity
    {
        return $this->forSender($message->connection, $message->externalUserId, $adapter);
    }

    /**
     * The identity of someone on `$connection` who did something other than
     * write (clicked a button, ran a command).
     */
    public function forSender(Model $connection, string $externalUserId, ChannelAdapter $adapter): ChannelIdentity
    {
        $identity = ChannelIdentity::query()->firstOrNew([
            'connection_type' => $connection->getMorphClass(),
            'connection_id' => $connection->getKey(),
            'external_user_id' => $externalUserId,
        ], ['channel' => $adapter->channel()]);

        if (! $this->isStale($identity)) {
            return $identity;
        }

        $sender = $adapter->sender($connection, $externalUserId);
        $email = filled($sender['email'] ?? null) ? Str::lower(trim((string) $sender['email'])) : null;

        $identity->fill([
            'email' => $email,
            'display_name' => $sender['name'] ?? $identity->display_name,
            'user_id' => $email === null ? null : $this->memberId($email),
            'checked_at' => now(),
        ])->save();

        return $identity;
    }

    private function isStale(ChannelIdentity $identity): bool
    {
        if (! $identity->exists || $identity->checked_at === null) {
            return true;
        }

        $maxAge = $identity->user_id === null
            ? now()->subMinutes(self::UNMATCHED_REFRESH_MINUTES)
            : now()->subHours(self::REFRESH_HOURS);

        return $identity->checked_at->lt($maxAge);
    }

    /**
     * Only a verified account: an unverified one could have been signed up
     * with someone else's address.
     */
    private function memberId(string $email): ?string
    {
        return User::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->whereNotNull('email_verified_at')
            ->value('id');
    }
}
