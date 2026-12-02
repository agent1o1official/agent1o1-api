<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Runs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use App\Http\Resources\Api\SuperAdmin\V1\Runs\SuperAdminRunShareResource;
use App\Http\Responses\ApiResponse;
use App\Models\Runs\RunShare;
use App\Services\Runs\RunShares;
use App\Services\SuperAdmin\Audit\SuperAdminAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public run links across every workspace, for acting on a report: list them
 * (newest first, most viewed, by workspace or state) and take one down with
 * a reason. The reason is kept on the link and in both audit logs.
 */
class SuperAdminRunShareController extends Controller
{
    public function __construct(
        private readonly RunShares $shares,
        private readonly SuperAdminAuditLogger $audit,
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['active', 'revoked', 'expired'])],
            'workspace_id' => ['nullable', 'uuid'],
            'run_id' => ['nullable', 'uuid'],
            'sort' => ['nullable', Rule::in(['newest', 'views'])],
        ]);

        $shares = RunShare::query()
            ->with(['workspace:id,name', 'run:id,workflow_id', 'run.workflow:id,name', 'creator:id,name,email'])
            ->when($request->filled('workspace_id'), fn (Builder $query) => $query->where('workspace_id', $request->string('workspace_id')))
            ->when($request->filled('run_id'), fn (Builder $query) => $query->where('run_id', $request->string('run_id')))
            ->when($request->input('status') === 'active', fn (Builder $query) => $query->active())
            ->when($request->input('status') === 'revoked', fn (Builder $query) => $query->whereNotNull('revoked_at'))
            ->when($request->input('status') === 'expired', fn (Builder $query) => $query->whereNull('revoked_at')->where('expires_at', '<=', now()))
            ->when($request->input('sort') === 'views', fn (Builder $query) => $query->orderByDesc('view_count'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request, 50))
            ->withQueryString();

        return ApiResponse::paginated(SuperAdminRunShareResource::collection($shares));
    }

    public function destroy(ReasonRequest $request, RunShare $share)
    {
        $before = ['revoked_at' => $share->revoked_at];
        $reason = (string) $request->validated('reason');

        $this->shares->revoke($share, $reason);

        $this->audit->record($request->user('super-admin'), 'runs.share_revoked', $share, $before, ['revoked_at' => $share->revoked_at], $reason);

        return ApiResponse::success((new SuperAdminRunShareResource($share->load(['workspace:id,name', 'creator:id,name,email'])))->resolve($request), 'Link taken down.');
    }
}
