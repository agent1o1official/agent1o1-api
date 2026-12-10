<?php

namespace Agent1o1\Workflows\Models;

use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\Models\Concerns\BecomesAppModel;
use Agent1o1\Workflows\Workflows;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable(['run_id', 'key', 'type', 'input', 'max_attempts', 'retry_delay_seconds'])]
class NodeRun extends Model
{
    use BecomesAppModel, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'attempt' => 1,
        'max_attempts' => 1,
        'retry_delay_seconds' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => NodeRunStatus::class,
            'input' => 'array',
            'output' => 'array',
            'usage' => 'array',
            'state' => 'array',
            'attempt' => 'integer',
            'max_attempts' => 'integer',
            'retry_delay_seconds' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'callback_expires_at' => 'datetime',
        ];
    }

    /**
     * Applies `$attributes` only if the row is still in one of `$from`:
     * checked under a row lock, so two workers (or a worker and a
     * cancellation) can't both act on the same state. Returns `false`, with
     * the model refreshed, when someone else moved the node first.
     *
     * @param  array<int, NodeRunStatus>  $from
     * @param  array<string, mixed>  $attributes
     */
    public function transitionFrom(array $from, array $attributes): bool
    {
        $moved = DB::transaction(function () use ($from, $attributes): bool {
            $current = static::query()->whereKey($this->getKey())->lockForUpdate()->first();

            if ($current === null || ! in_array($current->status, $from, true)) {
                return false;
            }

            $this->forceFill($attributes)->save();

            return true;
        });

        if (! $moved) {
            $this->refresh();
        }

        return $moved;
    }

    /**
     * Covariant, so the app's model may narrow it to its own run.
     *
     * @return BelongsTo<covariant Run, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(Workflows::model(Run::class));
    }

    /**
     * @return HasOne<WorkflowApproval, $this>
     */
    public function approval(): HasOne
    {
        return $this->hasOne(WorkflowApproval::class);
    }

    /**
     * Child `runs` started against this `NodeRun` as their `parent_node_id`:
     * a `subflow` node has one, a `loop` node has one per item.
     *
     * @return HasMany<Run, $this>
     */
    public function childRuns(): HasMany
    {
        return $this->hasMany(Workflows::model(Run::class), 'parent_node_id');
    }
}
