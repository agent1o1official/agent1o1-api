<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelStatus;
use App\Models\SuperAdmin\SuperAdmin;
use Database\Factories\Channels\ChannelStatusChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of a channel's platform status: by a super admin (`admin`),
 * by its scheduled launch (`schedule`) or by the failure watch
 * (`auto_pause`), with how many deployments it touched and how many
 * workspaces were told.
 */
#[Fillable(['channel', 'from_status', 'to_status', 'reason', 'source', 'changed_by', 'affected_deployments', 'notified_workspaces'])]
class ChannelStatusChange extends Model
{
    /** @use HasFactory<ChannelStatusChangeFactory> */
    use HasFactory, HasUuids;

    public const UPDATED_AT = null;

    public const string SOURCE_ADMIN = 'admin';

    public const string SOURCE_SCHEDULE = 'schedule';

    public const string SOURCE_AUTO_PAUSE = 'auto_pause';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'from_status' => ChannelStatus::class,
            'to_status' => ChannelStatus::class,
            'affected_deployments' => 'integer',
            'notified_workspaces' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'changed_by');
    }
}
