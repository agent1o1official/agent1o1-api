<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\ChannelInterestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone in a workspace looked at a channel that isn't out yet, and
 * whether they asked to hear when it is (`notify_requested_at`) and were
 * told (`notified_at`).
 */
#[Fillable(['channel', 'workspace_id', 'user_id', 'views', 'first_viewed_at', 'last_viewed_at', 'notify_requested_at', 'notified_at'])]
class ChannelInterest extends Model
{
    /** @use HasFactory<ChannelInterestFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'views' => 'integer',
            'first_viewed_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'notify_requested_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
