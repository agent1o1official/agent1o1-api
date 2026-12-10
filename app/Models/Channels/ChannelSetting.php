<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelStatus;
use App\Models\Changelog\ChangelogEntry;
use App\Models\SuperAdmin\SuperAdmin;
use App\Services\Channels\ChannelSettings;
use Database\Factories\Channels\ChannelSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The super admin's switches for one agent channel (see the migration).
 * Read through `ChannelSettings`, never directly: a channel with no row is
 * enabled with its defaults. Saving or deleting one drops that cache, so a
 * change takes effect at once.
 */
#[Fillable([
    'channel', 'status', 'status_reason', 'status_set_by_system', 'sort_order', 'badge', 'badge_until',
    'tagline', 'planned', 'coming_soon_message', 'maintenance_message', 'disabled_message',
    'allowed_plan_ids', 'limits', 'available_from', 'scheduled_status', 'show_launch_date',
    'launch_changelog_entry_id', 'launch_scheduled_by', 'auto_pause_enabled', 'auto_pause_failure_rate',
    'auto_pause_min_messages', 'auto_pause_window_minutes', 'updated_by',
])]
class ChannelSetting extends Model
{
    /** @use HasFactory<ChannelSettingFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'enabled',
        'status_set_by_system' => false,
        'show_launch_date' => false,
        'auto_pause_enabled' => false,
        'auto_pause_failure_rate' => 50,
        'auto_pause_min_messages' => 20,
        'auto_pause_window_minutes' => 15,
    ];

    protected static function booted(): void
    {
        static::saved(fn () => app(ChannelSettings::class)->forget());
        static::deleted(fn () => app(ChannelSettings::class)->forget());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => ChannelStatus::class,
            'scheduled_status' => ChannelStatus::class,
            'badge' => ChannelBadge::class,
            'status_set_by_system' => 'boolean',
            'show_launch_date' => 'boolean',
            'auto_pause_enabled' => 'boolean',
            'sort_order' => 'integer',
            'auto_pause_failure_rate' => 'integer',
            'auto_pause_min_messages' => 'integer',
            'auto_pause_window_minutes' => 'integer',
            'planned' => 'array',
            'allowed_plan_ids' => 'array',
            'limits' => 'array',
            'badge_until' => 'datetime',
            'available_from' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'updated_by');
    }

    /**
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function launchScheduler(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'launch_scheduled_by');
    }

    /**
     * @return BelongsTo<ChangelogEntry, $this>
     */
    public function launchChangelogEntry(): BelongsTo
    {
        return $this->belongsTo(ChangelogEntry::class, 'launch_changelog_entry_id');
    }
}
