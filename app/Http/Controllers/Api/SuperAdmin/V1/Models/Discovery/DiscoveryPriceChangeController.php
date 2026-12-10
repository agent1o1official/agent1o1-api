<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use Agent1o1\Inference\Models\ModelPrice;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\AcknowledgePriceChangesRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ProviderModelPriceChange;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiscoveryPriceChangeController extends Controller
{
    /**
     * Price changes the providers made, newest first: by default the ones
     * nobody has looked at yet. Each shows the price book's current price
     * for the model, so it is clear whether ours needs updating.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'all'])],
            'scope' => ['sometimes', Rule::in(['catalog', 'all'])],
            'provider' => ['sometimes', 'string', 'max:60'],
        ]);

        $page = ProviderModelPriceChange::query()
            ->with('modelCatalog')
            ->when($request->query('status', 'open') === 'open', fn ($query) => $query->whereNull('acknowledged_at'))
            ->when($request->query('scope') === 'catalog', fn ($query) => $query->whereNotNull('model_catalog_id'))
            ->when($request->filled('provider'), fn ($query) => $query->where('provider', $request->string('provider')->toString()))
            ->orderByDesc('detected_at')
            ->paginate(min(200, (int) $request->integer('per_page', 50)));

        $prices = ModelPrice::query()
            ->whereIn('provider', $page->getCollection()->pluck('provider')->unique()->all())
            ->whereIn('model_id', $page->getCollection()->pluck('model_id')->unique()->all())
            ->get()
            ->keyBy(fn (ModelPrice $price): string => "{$price->provider}:{$price->model_id}");

        return response()->json([
            'success' => true,
            'statusCode' => 200,
            'message' => 'Success',
            'data' => $page->getCollection()->map(fn (ProviderModelPriceChange $change): array => [
                'id' => $change->id,
                'provider_model_id' => $change->provider_model_id,
                'provider' => $change->provider,
                'model_id' => $change->model_id,
                'catalog' => $change->modelCatalog === null ? null : ['id' => $change->modelCatalog->id, 'slug' => $change->modelCatalog->slug],
                'old_pricing' => $change->old_pricing,
                'new_pricing' => $change->new_pricing,
                'change_pct' => round($change->change_ratio * 100, 1),
                'our_price' => ($price = $prices->get("{$change->provider}:{$change->model_id}")) === null ? null : [
                    'id' => $price->id, 'input' => $price->input_per_mtok, 'output' => $price->output_per_mtok, 'status' => $price->status->value,
                ],
                'detected_at' => $change->detected_at,
                'acknowledged_at' => $change->acknowledged_at,
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function acknowledge(AcknowledgePriceChangesRequest $request, ProviderModelSettings $settings): JsonResponse
    {
        $count = $settings->acknowledgePriceChanges($request->user('super-admin'), array_values($request->validated('ids')), $request->validated('reason'));

        return ApiResponse::success(['count' => $count], "{$count} price change(s) marked as reviewed.");
    }
}
