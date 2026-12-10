<?php

namespace App\Models\Workflows;

use Agent1o1\Workflows\Exceptions\WorkflowValidationException;
use Agent1o1\Workflows\LoopModeCompiler;
use Agent1o1\Workflows\Models\Workflow as BaseWorkflow;
use App\Exceptions\PublishApprovalRequiredException;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Workflows\WorkflowFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A workflow as the app knows it: its workspace, author, folder, tags,
 * pages and publish requests, and the review a publish may need first.
 *
 * @property-read Collection<int, WorkflowVersion> $versions
 * @property-read WorkflowVersion|null $currentVersion
 * @property-read Collection<int, Run> $runs
 */
class Workflow extends BaseWorkflow
{
    /** @use HasFactory<WorkflowFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Folder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_workflow');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workflow_favorites')->withTimestamps();
    }

    /**
     * @return HasMany<WorkflowPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(WorkflowPage::class);
    }

    /**
     * @return HasMany<WorkflowPublishRequest, $this>
     */
    public function publishRequests(): HasMany
    {
        return $this->hasMany(WorkflowPublishRequest::class);
    }

    /**
     * Snapshot the current draft graph as an immutable, publish-pinned
     * `WorkflowVersion`: see `publishGraph()`. Refused while the workspace
     * requires changes to be reviewed first: those go live through
     * `PublishRequestService::approve()` instead. Hidden child workflows
     * (`LoopModeCompiler`) are published as part of their parent and are
     * never reviewed on their own.
     *
     * @throws WorkflowValidationException
     * @throws PublishApprovalRequiredException
     */
    public function publishVersion(?string $notes = null, ?User $publisher = null): WorkflowVersion
    {
        if (! $this->is_internal && $this->workspace->requiresPublishApproval()) {
            throw new PublishApprovalRequiredException;
        }

        return WorkflowVersion::of($this->publishGraph($this->draftGraph(), $this->editorGraph(), $notes, $publisher));
    }
}
