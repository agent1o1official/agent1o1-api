<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use App\Contracts\Ai\ProviderModelSource;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\SuperAdmin\V1\Models\Discovery\DiscoveryProviderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelSync;
use App\Services\Ai\Discovery\ProviderModelSources;
use App\Services\Ai\ProviderPauses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryProviderController extends Controller
{
    public function __construct(
        private readonly ProviderModelSources $sources,
        private readonly ProviderPauses $pauses,
    ) {}

    /**
     * Every provider discovery can list, with its last sync and what it has
     * staged: the strip of cards at the top of the screen.
     */
    public function index(Request $request): JsonResponse
    {
        $newWindow = (int) config('model_discovery.new_window_days', 7);
        $count = fn (?callable $scope = null): array => ProviderModel::query()
            ->when($scope, fn (Builder $query) => $scope($query))
            ->selectRaw('provider, count(*) as aggregate')
            ->groupBy('provider')
            ->pluck('aggregate', 'provider')
            ->all();

        $counts = [
            'total' => $count(),
            'available' => $count(fn (Builder $query) => $query->available()),
            'new' => $count(fn (Builder $query) => $query->available()->recentlyAdded($newWindow)),
            'linked' => $count(fn (Builder $query) => $query->linked()),
            'ignored' => $count(fn (Builder $query) => $query->ignored()),
            'missing' => $count(fn (Builder $query) => $query->missing()),
        ];

        $paused = $this->pauses->all();

        $providers = array_map(fn (ProviderModelSource $source): array => [
            'provider' => $source->provider(),
            'label' => $source->label(),
            'driver' => $source->driver(),
            'available' => $source->isAvailable(),
            'paused' => array_key_exists($source->provider(), $paused),
            'last_sync' => ProviderModelSync::query()->where('provider', $source->provider())->latest()->latest('id')->first(),
            'counts' => array_map(fn (array $byProvider): int => (int) ($byProvider[$source->provider()] ?? 0), $counts),
        ], $this->sources->all());

        return ApiResponse::success(DiscoveryProviderResource::collection($providers)->resolve($request));
    }
}
