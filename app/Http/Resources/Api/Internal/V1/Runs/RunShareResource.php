<?php

namespace App\Http\Resources\Api\Internal\V1\Runs;

use App\Models\Runs\RunShare;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A run's public link as its workspace sees it: the URL only while the link
 * opens, so a revoked or expired one can't be copied by mistake.
 *
 * @mixin RunShare
 */
class RunShareResource extends JsonResource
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
            'url' => $active ? $this->url() : null,
            'active' => $active,
            'show_input' => $this->show_input,
            'show_output' => $this->show_output,
            'show_steps' => $this->show_steps,
            'show_branding' => $this->show_branding,
            'expires_at' => $this->expires_at,
            'revoked_at' => $this->revoked_at,
            'revoked_reason' => $this->revoked_reason,
            'view_count' => $this->view_count,
            'last_viewed_at' => $this->last_viewed_at,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
