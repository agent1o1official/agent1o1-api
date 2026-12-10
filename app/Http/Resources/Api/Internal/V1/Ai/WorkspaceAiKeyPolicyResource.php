<?php

namespace App\Http\Resources\Api\Internal\V1\Ai;

use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use App\Enums\Workspaces\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkspaceAiKeyPolicy
 */
class WorkspaceAiKeyPolicyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'platform_usage' => $this->platform_usage->value,
            'allow_personal_keys' => $this->allow_personal_keys,
            'team_keys_cover_personal_assistants' => $this->team_keys_cover_personal_assistants,
            'can_manage' => $request->user()->can(Permission::AiCredentialManage->value),
            'updated_at' => $this->updated_at,
        ];
    }
}
