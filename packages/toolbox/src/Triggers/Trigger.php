<?php

namespace Agent1o1\Toolbox\Triggers;

use Agent1o1\Toolbox\Runs\TriggerType;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Something that starts a run automatically: a webhook URL, a schedule, a
 * poll, or "Run now". The app creates the `triggers` table and adds what it
 * starts (a workflow or an agent), its owners and its circuit breaker; this
 * is the part an integration's push source reads.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $target_type
 * @property string $target_id
 * @property TriggerType $type
 * @property string|null $preset_id
 * @property array<string, mixed>|null $config
 * @property string|null $token
 * @property string|null $signing_secret
 * @property bool $is_active
 * @property string|null $disabled_reason
 * @property string|null $credential_id
 * @property array<string, mixed>|null $poll_cursor
 * @property int $consecutive_failure_count
 * @property int $consecutive_skip_count
 * @property Carbon|null $last_run_at
 * @property Carbon|null $next_run_at
 * @property Carbon|null $next_poll_at
 * @property string|null $created_by
 * @property string|null $trigger_node_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'workspace_id', 'target_type', 'target_id', 'type', 'preset_id', 'config',
    'is_active', 'credential_id', 'created_by',
])]
#[Hidden(['signing_secret'])]
class Trigger extends Model
{
    use BecomesAppModel, HasUuids;

    protected $table = 'triggers';

    /**
     * Defaults for a new trigger: on, with clean failure and skip streaks.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'consecutive_failure_count' => 0,
        'consecutive_skip_count' => 0,
    ];

    /**
     * The attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TriggerType::class,
            'config' => 'array',
            'signing_secret' => 'encrypted',
            'is_active' => 'boolean',
            'poll_cursor' => 'array',
            'consecutive_failure_count' => 'integer',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
            'next_poll_at' => 'datetime',
            'consecutive_skip_count' => 'integer',
        ];
    }
}
