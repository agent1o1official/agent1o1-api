<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Channels\Concerns\ChecksChannelAvailability;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\TeamsTenant;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\Teams\TeamsAppPackage;
use App\Services\Channels\Teams\TeamsConnectCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The workspace's Microsoft Teams connection: whether Teams is set up on
 * this server, which organisations are linked, a code to link one, the
 * app package to upload to Teams, and unlinking.
 */
class TeamsConnectionController extends Controller
{
    use ChecksChannelAvailability;

    public function show(Workspace $workspace): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);

        return ApiResponse::success(['teams' => [
            'available' => $this->configured(),
            'app_name' => config('channels.teams.app_name'),
            'tenants' => TeamsTenant::query()
                ->where('workspace_id', $workspace->id)
                ->get(['id', 'tenant_id', 'created_at'])
                ->map(fn (TeamsTenant $tenant): array => ['id' => $tenant->id, 'tenant_id' => $tenant->tenant_id, 'connected_at' => $tenant->created_at])
                ->all(),
        ]]);
    }

    /**
     * A one-time code to send the bot as `connect <code>`. Linking a whole
     * organisation takes an admin of this workspace.
     */
    public function code(Request $request, Workspace $workspace, TeamsConnectCodes $codes): JsonResponse
    {
        $this->requirePermission(Permission::ConnectorManage);
        $this->ensureChannelAvailable($workspace, Channel::Teams);
        abort_unless($this->configured(), 404, 'Teams is not set up on this server.');

        return ApiResponse::success([
            'code' => $codes->issue($workspace, $request->user()),
            'expires_in_minutes' => TeamsConnectCodes::VALID_MINUTES,
        ]);
    }

    public function package(Workspace $workspace, TeamsAppPackage $package): BinaryFileResponse
    {
        $this->requirePermission(Permission::AgentView);
        abort_unless($this->configured(), 404, 'Teams is not set up on this server.');

        return response()->download($package->zip(), 'teams-app.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /**
     * Its conversations stay in the agents' history.
     */
    public function destroy(Workspace $workspace, TeamsTenant $tenant): Response
    {
        $this->requirePermission(Permission::ConnectorManage);
        abort_if($tenant->workspace_id !== $workspace->id, 404);

        $tenant->deployments()->delete();
        $tenant->delete();

        return ApiResponse::noContent();
    }

    private function configured(): bool
    {
        return filled(config('channels.teams.app_id')) && filled(config('channels.teams.app_password'));
    }
}
