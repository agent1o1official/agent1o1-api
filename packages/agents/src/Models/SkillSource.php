<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Agents\Enums\SkillSourceStatus;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A GitHub repository the workspace's skills are synced from: see
 * `Services\Agents\Skills\SkillSync`. Sources are read-only unless
 * two-way sync is explicitly enabled. Sync state and baselines are
 * engine-managed and cannot be mass assigned.
 */
#[Fillable(['workspace_id', 'created_by', 'connector_credential_id', 'repo', 'branch', 'path', 'is_shared'])]
class SkillSource extends Model
{
    use BecomesAppModel, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'is_shared' => true,
        'skills_count' => 0,
        'two_way' => false,
        'publish_once' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SkillSourceStatus::class,
            'two_way' => 'boolean',
            'publish_once' => 'boolean',
            'repository_private' => 'boolean',
            'fork_request' => 'array',
            'sync_baseline' => 'array',
            'sync_conflicts' => 'array',
            'is_shared' => 'boolean',
            'last_synced_at' => 'datetime',
            'skills_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<Skill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(AppModels::model(Skill::class));
    }

    /**
     * The repository folder on GitHub, at the synced branch.
     */
    public function url(?string $path = null): string
    {
        $path = trim($path ?? (string) $this->path, '/');

        return "https://github.com/{$this->repo}".($this->branch !== null || $path !== '' ? '/tree/'.($this->branch ?? 'HEAD').($path !== '' ? "/{$path}" : '') : '');
    }
}
