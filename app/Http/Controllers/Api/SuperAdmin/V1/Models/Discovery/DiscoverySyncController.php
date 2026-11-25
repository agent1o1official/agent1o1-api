<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use App\Contracts\Ai\ProviderModelSource;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\SuperAdmin\V1\Models\Discovery\ProviderModelSyncResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ProviderModelSync;
use App\Services\Ai\Discovery\ProviderModelDiscovery;
use App\Services\Ai\Discovery\ProviderModelSources;
use App\Services\Ai\Discovery\ProviderModelSyncer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class DiscoverySyncController extends Controller
{
    public function __construct(
        private readonly ProviderModelSources $sources,
        private readonly ProviderModelDiscovery $discovery,
        private readonly ProviderModelSyncer $syncer,
    ) {}

    /**
     * The history of sync runs, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['provider' => ['sometimes', 'string', 'max:60']]);

        return ApiResponse::paginated(ProviderModelSyncResource::collection(
            ProviderModelSync::query()
                ->when($request->filled('provider'), fn ($query) => $query->where('provider', $request->string('provider')->toString()))
                ->latest()
                ->latest('id')
                ->paginate(min(200, (int) $request->integer('per_page', 50))),
        ));
    }

    /**
     * Reads every listable provider (or the ones named) in the background.
     * Providers already being read are left out.
     */
    public function syncAll(Request $request): JsonResponse
    {
        $available = array_map(fn (ProviderModelSource $source): string => $source->provider(), $this->sources->available());

        $validated = $request->validate([
            'providers' => ['sometimes', 'array', 'min:1'],
            'providers.*' => ['string', Rule::in($available)],
        ]);

        $runs = $this->discovery->dispatch($validated['providers'] ?? $available, 'manual', $request->user('super-admin'));

        if ($runs === []) {
            return ApiResponse::error('Every provider asked for is already being read, or none can be listed.', Response::HTTP_CONFLICT);
        }

        return ApiResponse::success(ProviderModelSyncResource::collection(array_map(fn (ProviderModelSync $run): ProviderModelSync => $run->refresh(), $runs))->resolve($request), 'Sync queued.', Response::HTTP_ACCEPTED);
    }

    public function syncProvider(Request $request, string $provider): JsonResponse
    {
        $source = $this->sources->for($provider);

        abort_if($source === null, Response::HTTP_NOT_FOUND, "There is no model list source for [{$provider}].");

        if (! $source->isAvailable()) {
            return ApiResponse::error("The platform has no key or address for [{$provider}], so its model list cannot be read.", Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($this->syncer->isActive($provider)) {
            return ApiResponse::error("[{$provider}] is already being read.", Response::HTTP_CONFLICT);
        }

        $runs = $this->discovery->dispatch([$provider], 'manual', $request->user('super-admin'));

        return ApiResponse::success((new ProviderModelSyncResource($runs[0]->refresh()))->resolve($request), 'Sync queued.', Response::HTTP_ACCEPTED);
    }
}
