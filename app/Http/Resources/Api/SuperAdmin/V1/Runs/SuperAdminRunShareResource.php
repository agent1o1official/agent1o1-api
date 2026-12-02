<?php

namespace App\Http\Resources\Api\SuperAdmin\V1\Runs;

use App\Models\Runs\RunShare;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A public run link for moderation: whose it is, what it shows and whether it
 * still opens. The link itself is public, so its URL is included while it
 * opens, for checking a report against what visitors actually see.
 *
 * @mixin RunShare
 */
class SuperAdminRunShareResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $active = $this->isActive();

        return [
            'id' => $this->id,
            'run_id' => $this->run_id,
            'workspace_id' => $this->workspace_id,
            'workspace' => $this->whenLoaded('workspace', fn () => $this->workspace === null ? null : [
                'id' => $this->workspace->id,
                'name' => $this->workspace->name,
            ]),
            'workflow' => $this->whenLoaded('run', fn () => $this->run?->workflow === null ? null : [
                'id' => $this->run->workflow->id,
                'name' => $this->run->workflow->name,
            ]),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator === null ? null : [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
            ]),
            'status' => match (true) {
                $this->revoked_at !== null => 'revoked',
                ! $active => 'expired',
                default => 'active',
            },
            'url' => $active ? $this->url() : null,
            'show_input' => $this->show_input,
            'show_output' => $this->show_output,
            'show_steps' => $this->show_steps,
            'view_count' => $this->view_count,
            'last_viewed_at' => $this->last_viewed_at,
            'expires_at' => $this->expires_at,
            'revoked_at' => $this->revoked_at,
            'revoked_reason' => $this->revoked_reason,
            'created_at' => $this->created_at,
        ];
    }
}
