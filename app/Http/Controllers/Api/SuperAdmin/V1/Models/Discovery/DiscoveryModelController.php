<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\IgnoreProviderModelsRequest;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\ListProviderModelsRequest;
use App\Http\Resources\Api\SuperAdmin\V1\Models\Discovery\ProviderModelResource;
use App\Http\Resources\Api\SuperAdmin\V1\Models\SuperAdminModelResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ProviderModel;
use App\Services\Ai\Discovery\ProviderModelMatcher;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelFilter;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelIgnorer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryModelController extends Controller
{
    public function __construct(
        private readonly ProviderModelFilter $filter,
        private readonly ProviderModelMatcher $matcher,
    ) {}

    /**
     * The staged models, filtered and sorted. Defaults to the chat models
     * that are still available to import.
     */
    public function index(ListProviderModelsRequest $request): JsonResponse
    {
        $filters = $request->filters();

        $page = $this->filter->sort($this->filter->query($filters), $filters)
            ->with('modelCatalog')
            ->paginate(min(200, (int) $request->integer('per_page', 50)))
            ->withQueryString();

        $siblings = $this->matcher->siblingCounts($page->getCollection()->pluck('canonical_key')->all());

        $page->getCollection()->each(function (ProviderModel $model) use ($siblings): void {
            $model->setRelation('suggestedCatalog', $this->matcher->suggestionFor($model));
            $model->setAttribute('sibling_count', $siblings[$model->canonical_key] ?? 0);
        });

        return ApiResponse::paginated(ProviderModelResource::collection($page));
    }

    /**
     * One staged model in full: its raw listing, the same model at other
     * providers, and the catalog entry it is (or would be) a route of.
     */
    public function show(Request $request, ProviderModel $providerModel): JsonResponse
    {
        $providerModel->load('modelCatalog.routes', 'modelCatalog.minPlan');
        $suggested = $this->matcher->suggestionFor($providerModel);
        $siblings = $this->matcher->siblings($providerModel);

        $providerModel->setRelation('suggestedCatalog', $suggested);
        $providerModel->setAttribute('sibling_count', $siblings->count());

        return ApiResponse::success([
            ...(new ProviderModelResource($providerModel))->resolve($request),
            'raw' => $providerModel->raw,
            'siblings' => ProviderModelResource::collection($siblings)->resolve($request),
            'catalog' => $providerModel->modelCatalog === null ? null : (new SuperAdminModelResource($providerModel->modelCatalog))->resolve($request),
        ]);
    }

    /**
     * Counts for the filter sidebar, under the other filters in use.
     */
    public function facets(ListProviderModelsRequest $request): JsonResponse
    {
        return ApiResponse::success($this->filter->facets($request->filters()));
    }

    public function ignore(IgnoreProviderModelsRequest $request, ProviderModelIgnorer $ignorer): JsonResponse
    {
        $count = $ignorer->ignore($request->user('super-admin'), $request->selection(), $request->validated('reason'));

        return ApiResponse::success(['count' => $count], "{$count} model(s) ignored.");
    }

    public function unignore(IgnoreProviderModelsRequest $request, ProviderModelIgnorer $ignorer): JsonResponse
    {
        $count = $ignorer->unignore($request->user('super-admin'), $request->selection(), $request->validated('reason'));

        return ApiResponse::success(['count' => $count], "{$count} model(s) brought back.");
    }
}
