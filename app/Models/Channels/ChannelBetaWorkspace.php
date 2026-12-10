<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelSettings;
use Database\Factories\Channels\ChannelBetaWorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A workspace let into a channel while it is in beta.
 */
#[Fillable(['channel', 'workspace_id', 'note', 'added_by'])]
class ChannelBetaWorkspace extends Model
{
    /** @use HasFactory<ChannelBetaWorkspaceFactory> */
    use HasFactory, HasUuids;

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
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function adder(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'added_by');
    }
}
