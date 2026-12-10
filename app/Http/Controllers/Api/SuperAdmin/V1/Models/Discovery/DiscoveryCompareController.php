<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use Agent1o1\Inference\Models\ModelRoute;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\MakeRouteFirstRequest;
use App\Http\Responses\ApiResponse;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelComparison;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryCompareController extends Controller
{
    public function __construct(private readonly ProviderModelComparison $comparison) {}

    /**
     * One model across every provider: price, margin per plan, and where it
     * sits in the catalog entry's routes.
     */
    public function show(Request $request): JsonResponse
    {
        $request->validate(['canonical_key' => ['required', 'string', 'max:255']]);

        return ApiResponse::success($this->comparison->compare($request->string('canonical_key')->toString()));
    }

    public function makeFirst(MakeRouteFirstRequest $request): JsonResponse
    {
        $route = ModelRoute::query()->with('modelCatalog')->findOrFail($request->validated('route_id'));
        $catalog = $this->comparison->makeFirst($request->user('super-admin'), $route, $request->validated('reason'));

        return ApiResponse::success(['model_catalog_id' => $catalog->id, 'route_id' => $route->id], "{$route->execution_provider} is now tried first for {$catalog->slug}.");
    }
}
