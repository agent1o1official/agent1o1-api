<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\GoLiveRequest;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\ReplaceGoneModelRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ProviderModel;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelGoLive;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelReplacer;
use Illuminate\Http\JsonResponse;

class DiscoveryGoLiveController extends Controller
{
    /**
     * Import, switch the route on and switch the model on for members, in one
     * step, for models whose price is already verified.
     */
    public function goLive(GoLiveRequest $request, ProviderModelGoLive $goLive): JsonResponse
    {
        $models = ProviderModel::query()->whereKey($request->validated('ids'))->get();
        $result = $goLive->goLive($request->user('super-admin'), $models, $request->validated('reason'));

        return ApiResponse::success($result, sprintf('%d live, %d skipped, %d failed.', $result['live'], $result['skipped'], $result['failed']));
    }

    /**
     * The same model at other providers, for a model whose provider stopped listing it.
     */
    public function replacements(ProviderModel $providerModel, ProviderModelReplacer $replacer): JsonResponse
    {
        return ApiResponse::success($replacer->replacements($providerModel));
    }

    public function replace(ReplaceGoneModelRequest $request, ProviderModel $providerModel, ProviderModelReplacer $replacer): JsonResponse
    {
        $replacement = ProviderModel::query()->findOrFail($request->validated('replacement_id'));
        $route = $replacer->replace($request->user('super-admin'), $providerModel, $replacement, $request->validated('reason'));

        return ApiResponse::success(['route_id' => $route->id, 'model_catalog_id' => $route->model_catalog_id], "Now served by {$replacement->provider}. The gone route is switched off.");
    }
}
