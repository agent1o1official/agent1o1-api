<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use Database\Factories\Channels\ChannelMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message in or out of a channel. `idempotency_key` is unique, so an
 * event the channel retries, or a reply a retried job sends again, is
 * handled once. Outbound rows double as the outbox.
 */
#[Fillable(['channel', 'direction', 'idempotency_key', 'conversation_id', 'external_message_id', 'status', 'attempts', 'payload', 'error'])]
class ChannelMessage extends Model
{
    /** @use HasFactory<ChannelMessageFactory> */
    use HasFactory, HasUuids, MassPrunable;

    public const int KEEP_DAYS = 90;

    /**
     * The `error` of an inbound message left unanswered because the
     * platform paused its channel (`ChannelAvailability`).
     */
    public const string PLATFORM_PAUSED = 'platform_paused';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'direction' => ChannelMessageDirection::class,
            'status' => ChannelMessageStatus::class,
            'payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ChannelConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChannelConversation::class, 'conversation_id');
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
