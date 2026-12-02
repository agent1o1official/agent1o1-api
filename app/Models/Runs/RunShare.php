<?php

namespace App\Models\Runs;

use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Runs\RunShareFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A public link to one run's result, opened by anyone who has it: see
 * `RunShares` for making and revoking one, `RunSharePresenter` for what a
 * visitor sees.
 *
 * The token in the link is the only key. A link that is revoked or past
 * `expires_at` answers 404, exactly like one that never existed.
 */
#[Fillable([
    'workspace_id', 'run_id', 'token', 'created_by', 'show_input', 'show_output', 'show_steps',
    'show_branding', 'expires_at',
])]
#[Hidden(['token'])]
class RunShare extends Model
{
    /** @use HasFactory<RunShareFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'show_input' => false,
        'show_output' => true,
        'show_steps' => true,
        'show_branding' => true,
        'view_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_input' => 'boolean',
            'show_output' => 'boolean',
            'show_steps' => 'boolean',
            'show_branding' => 'boolean',
            'view_count' => 'integer',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_viewed_at' => 'datetime',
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
     * @return BelongsTo<Run, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Links that open: not revoked and not expired.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * The link a visitor opens, on the frontend.
     */
    public function url(): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/s/'.$this->token;
    }
}
