<?php

namespace Agent1o1\Toolbox\Tests\Runs\Fixtures;

use Agent1o1\Toolbox\Runs\HasLifecycle;
use Agent1o1\Toolbox\Runs\Run;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * A piece of agent work with a lifecycle of its own, the way the agents
 * package's eval runs and reflection reviews are.
 *
 * @property int $id
 * @property ReviewStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property string|null $error
 */
class Review extends Model
{
    use HasLifecycle;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return MorphMany<Run, $this>
     */
    public function runs(): MorphMany
    {
        return $this->morphMany(Run::class, 'runnable');
    }

    protected function lifecycle(): array
    {
        return [
            'running' => ReviewStatus::Running,
            'completed' => ReviewStatus::Completed,
            'failed' => ReviewStatus::Failed,
            'started_at' => 'started_at',
            'finished_at' => 'completed_at',
            'error' => 'error',
        ];
    }
}
