<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['skill_id', 'title', 'content', 'sort_order'])]
class SkillReference extends Model
{
    use BecomesAppModel, HasUuids;

    public const int CONTENT_MAX_LENGTH = 100000;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Skill, $this>
     */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Skill::class));
    }
}
