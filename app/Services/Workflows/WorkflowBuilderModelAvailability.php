<?php

namespace App\Services\Workflows;

use Agent1o1\Inference\Models\ModelCatalog;
use App\Jobs\Workflows\ProcessWorkflowBuilderMessageJob;
use App\Services\Ai\WorkspaceModelView;
use Illuminate\Validation\ValidationException;

/**
 * Whether the chat-based workflow builder has any model to run on for one
 * member of one workspace: the builder's own internal entry, or any model in
 * the public picker, served by the member's own provider key or by a model
 * the platform provides. With neither, the editor hides the assistant and a
 * message is refused, instead of falling back to the app's default provider.
 */
class WorkflowBuilderModelAvailability
{
    public function isAvailableFor(string $workspaceId, string $userId): bool
    {
        $view = WorkspaceModelView::forMember($workspaceId, $userId);

        return ModelCatalog::query()
            ->with(['routes' => fn ($query) => $query->where('is_enabled', true)])
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->where('is_internal', false)
                ->orWhere('slug', ProcessWorkflowBuilderMessageJob::MODEL_CATALOG_SLUG))
            ->get()
            ->contains(fn (ModelCatalog $entry): bool => $entry->slug === ProcessWorkflowBuilderMessageJob::MODEL_CATALOG_SLUG
                ? $view->canServe($entry)
                : $view->describe($entry)['is_available']);
    }

    /**
     * @throws ValidationException
     */
    public function assertAvailableFor(string $workspaceId, string $userId): void
    {
        if (! $this->isAvailableFor($workspaceId, $userId)) {
            throw ValidationException::withMessages([
                'model' => ['No AI model is available for the workflow builder. Connect an AI provider key to use the assistant.'],
            ]);
        }
    }
}
