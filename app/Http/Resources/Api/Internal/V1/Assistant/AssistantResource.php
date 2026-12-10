<?php

namespace App\Http\Resources\Api\Internal\V1\Assistant;

use Agent1o1\Inference\Access\SourcePreference;
use App\Models\Assistant\Assistant;
use App\Services\Ai\WorkspaceModelView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Assistant
 */
class AssistantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'user_id' => $this->user_id,
            'model_catalog_id' => $this->model_catalog_id,
            // The source id the picker uses (never the route or supplier), or null for the workspace's choice.
            'model_source' => ($source = SourcePreference::fromArray($this->model_source)) === null ? null : [
                'source' => WorkspaceModelView::sourceIdFor($source),
                'strict' => $source->strict,
            ],
            'instructions' => $this->instructions,
            'settings' => $this->settings ?? (object) [],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
