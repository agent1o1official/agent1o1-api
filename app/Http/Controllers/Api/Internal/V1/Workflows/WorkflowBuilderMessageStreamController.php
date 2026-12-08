<?php

namespace App\Http\Controllers\Api\Internal\V1\Workflows;

use App\Broadcasting\StreamReplay;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Broadcasting\StreamCatchUpRequest;
use App\Http\Responses\ApiResponse;
use App\Jobs\Workflows\ProcessWorkflowBuilderMessageJob;
use App\Models\Workflows\Builder\WorkflowBuilderMessage;
use App\Models\Workflows\Builder\WorkflowBuilderSession;
use App\Models\Workspaces\Workspace;
use Illuminate\Http\JsonResponse;

/**
 * Catch-up for a builder reply streamed on the session's channel
 * (`ProcessWorkflowBuilderMessageJob`): the events of its stream after
 * `after_seq`, for a canvas that saw a gap in `seq` or reconnected mid-reply.
 * Kept briefly and capped (`StreamReplay`): when `truncated` is true, fetch
 * the message (`WorkflowBuilderMessageController::show()`).
 */
class WorkflowBuilderMessageStreamController extends Controller
{
    public function __construct(private readonly StreamReplay $replay) {}

    public function __invoke(StreamCatchUpRequest $request, Workspace $workspace, WorkflowBuilderSession $session, WorkflowBuilderMessage $message): JsonResponse
    {
        $this->requirePermission(Permission::WorkflowBuilderUse);
        $this->ensureBelongsToWorkspace($workspace, $session);
        abort_if($message->session_id !== $session->id, 404);

        return ApiResponse::success($this->replay->since(ProcessWorkflowBuilderMessageJob::streamId($message->id), $request->afterSeq()));
    }
}
