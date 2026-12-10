<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\User;
use Database\Factories\Channels\ChannelIdentityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A sender on a channel connection and the member they are: matched by
 * verified email, or linked by hand (`linked_at`) where the channel has no
 * email to match on. `user_id` is null for someone who isn't a member
 * (yet): they are told how to get access.
 */
#[Fillable(['channel', 'connection_type', 'connection_id', 'external_user_id', 'user_id', 'email', 'display_name', 'checked_at', 'linked_at'])]
class ChannelIdentity extends Model
{
    /** @use HasFactory<ChannelIdentityFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'checked_at' => 'datetime',
            'linked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
