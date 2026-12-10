<?php

namespace App\Http\Controllers\Api\Internal\V1\Ai;

use Agent1o1\Inference\Enums\ModelSourceKind;
use Agent1o1\Inference\Models\WorkspaceModelPreference;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Ai\UpdateModelPreferenceRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Workspaces\Workspace;
use App\Services\Ai\WorkspaceModelView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Where the workspace runs a model: one of its sources, or back to Automatic
 * (no row). Only someone who may update the workspace may change it; every
 * change is audited (`AuditObserver`).
 */
class WorkspaceModelPreferenceController extends Controller
{
    public function update(UpdateModelPreferenceRequest $request, Workspace $workspace, string $modelCatalogId): JsonResponse
    {
        $preference = $request->preference();
        $existing = WorkspaceModelPreference::query()
            ->where('workspace_id', $workspace->id)
            ->where('model_catalog_id', $modelCatalogId)
            ->first();

        if ($preference->isAutomatic()) {
            $existing?->delete();
        } else {
            ($existing ?? new WorkspaceModelPreference(['workspace_id' => $workspace->id, 'model_catalog_id' => $modelCatalogId]))
                ->fill([
                    'model_route_id' => $preference->kind === ModelSourceKind::Platform ? $preference->routeId : null,
                    'own_key_provider' => $preference->kind === ModelSourceKind::OwnKey ? $preference->provider : null,
                    'strict' => $preference->strict,
                    'set_by' => $request->user()->id,
                ])
                ->save();
        }

        return ApiResponse::success($this->present($modelCatalogId, $preference->isAutomatic() ? 'auto' : WorkspaceModelView::sourceIdFor($preference), $preference->strict), 'Model source updated.');
    }

    public function destroy(Request $request, Workspace $workspace, string $modelCatalogId): JsonResponse
    {
        $this->requirePermission(Permission::WorkspaceUpdate);

        WorkspaceModelPreference::query()
            ->where('workspace_id', $workspace->id)
            ->where('model_catalog_id', $modelCatalogId)
            ->first()
            ?->delete();

        return ApiResponse::success($this->present($modelCatalogId, 'auto', false), 'Model source reset to Automatic.');
    }

    /**
     * @return array{preference: array{model_catalog_id: string, selected_source: string, strict: bool}}
     */
    private function present(string $modelCatalogId, string $source, bool $strict): array
    {
        return ['preference' => ['model_catalog_id' => $modelCatalogId, 'selected_source' => $source, 'strict' => $strict]];
    }
}
