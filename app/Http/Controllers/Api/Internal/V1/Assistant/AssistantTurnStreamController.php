<?php

namespace App\Http\Controllers\Api\Internal\V1\Assistant;

use App\Broadcasting\StreamReplay;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Assistant\Concerns\ResolvesOwnAssistant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Broadcasting\StreamCatchUpRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Assistant\AssistantSession;
use App\Models\Assistant\AssistantTurn;
use App\Models\Workspaces\Workspace;
use App\Services\Assistant\Runtime\TurnRunner;
use Illuminate\Http\JsonResponse;

/**
 * Catch-up for a turn streamed to the owner (`TurnRunner`): the events of
 * its stream after `after_seq`, for a subscriber that saw a gap in `seq` or
 * reconnected mid-turn. Owner-only, like every assistant route. Kept briefly
 * and capped (`StreamReplay`): when `truncated` is true, fetch the turn.
 */
class AssistantTurnStreamController extends Controller
{
    use ResolvesOwnAssistant;

    public function __construct(private readonly StreamReplay $replay) {}

    public function __invoke(StreamCatchUpRequest $request, Workspace $workspace, AssistantSession $session, AssistantTurn $turn): JsonResponse
    {
        $this->requirePermission(Permission::AssistantUse);
        $this->ensureOwnTurn($request, $workspace, $session, $turn);

        return ApiResponse::success($this->replay->since(TurnRunner::streamId($turn), $request->afterSeq()));
    }
}
