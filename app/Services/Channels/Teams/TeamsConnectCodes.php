<?php

namespace App\Services\Channels\Teams;

use App\Models\Channels\TeamsTenant;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Links a Microsoft 365 organisation to a workspace. An admin gets a short
 * code in the app and sends `connect <code>` to the bot in Teams; the
 * organisation that message came from is then this workspace's. A code
 * works once, for 30 minutes.
 */
class TeamsConnectCodes
{
    public const int VALID_MINUTES = 30;

    public function issue(Workspace $workspace, User $user): string
    {
        $code = Str::upper(Str::random(8));

        Cache::put($this->key($code), ['workspace_id' => $workspace->id, 'user_id' => $user->id], now()->addMinutes(self::VALID_MINUTES));

        return $code;
    }

    /**
     * Links `$tenantId` with `$code`; null when the code is wrong or used, or
     * the organisation already belongs to a workspace.
     */
    public function redeem(string $code, string $tenantId, string $serviceUrl): ?TeamsTenant
    {
        $issued = Cache::pull($this->key(Str::upper(trim($code))));

        if (! is_array($issued) || TeamsTenant::query()->where('tenant_id', $tenantId)->exists()) {
            return null;
        }

        return TeamsTenant::query()->create([
            'workspace_id' => $issued['workspace_id'],
            'tenant_id' => $tenantId,
            'service_url' => $serviceUrl,
            'connected_by' => $issued['user_id'],
        ]);
    }

    private function key(string $code): string
    {
        return "teams-connect:{$code}";
    }
}
