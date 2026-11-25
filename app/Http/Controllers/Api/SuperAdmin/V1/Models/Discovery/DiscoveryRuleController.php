<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use App\Enums\SuperAdmin\SuperAdminAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\ImportRuleRequest;
use App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery\SaveFilterRequest;
use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use App\Http\Resources\Api\SuperAdmin\V1\Models\Discovery\ProviderModelImportResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ProviderModelImportRule;
use App\Models\Ai\ProviderModelSavedFilter;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelFilter;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelRuleRunner;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DiscoveryRuleController extends Controller
{
    public function __construct(
        private readonly ProviderModelSettings $settings,
        private readonly ProviderModelFilter $filter,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(ProviderModelImportRule::query()->with('superAdmin')->orderBy('name')->get()->map(fn (ProviderModelImportRule $rule): array => $this->rule($rule))->all());
    }

    public function store(ImportRuleRequest $request): JsonResponse
    {
        $rule = $this->settings->createRule($request->user('super-admin'), $request->ruleData(), $request->validated('reason'));

        return ApiResponse::created($this->rule($rule->load('superAdmin')), 'Rule saved. It applies to models found from the next nightly run.');
    }

    public function update(ImportRuleRequest $request, ProviderModelImportRule $rule): JsonResponse
    {
        $rule = $this->settings->updateRule($request->user('super-admin'), $rule, $request->ruleData(), $request->validated('reason'));

        return ApiResponse::success($this->rule($rule->load('superAdmin')), 'Rule updated.');
    }

    public function destroy(ReasonRequest $request, ProviderModelImportRule $rule): Response
    {
        $this->settings->deleteRule($request->user('super-admin'), $rule, $request->validated('reason'));

        return ApiResponse::noContent();
    }

    /**
     * Applies a rule now, to everything available that it matches.
     */
    public function run(Request $request, ProviderModelImportRule $rule, ProviderModelRuleRunner $runner): JsonResponse
    {
        abort_if($rule->superAdmin === null, Response::HTTP_CONFLICT, 'The admin who made this rule no longer exists. Save it again under your name.');

        $import = $runner->run($rule);

        return $import === null
            ? ApiResponse::success(null, 'Nothing available matches this rule right now.')
            : ApiResponse::success((new ProviderModelImportResource($import))->resolve($request), 'Rule applied.', $import->status->isFinished() ? Response::HTTP_OK : Response::HTTP_ACCEPTED);
    }

    public function filters(): JsonResponse
    {
        return ApiResponse::success(ProviderModelSavedFilter::query()->with('superAdmin')->orderBy('name')->get()->map(fn (ProviderModelSavedFilter $filter): array => [
            'id' => $filter->id,
            'name' => $filter->name,
            'filters' => $filter->filters,
            'created_by' => $filter->superAdmin?->name,
            'count' => $this->filter->query($filter->filters)->count(),
        ])->all());
    }

    public function saveFilter(SaveFilterRequest $request): JsonResponse
    {
        $filter = $this->settings->saveFilter($request->user('super-admin'), $request->validated('name'), $request->filters());

        return ApiResponse::created(['id' => $filter->id, 'name' => $filter->name, 'filters' => $filter->filters], 'Filter saved.');
    }

    /**
     * Anyone may delete a filter they saved; deleting someone else's needs `models.manage`.
     */
    public function deleteFilter(Request $request, ProviderModelSavedFilter $filter): Response
    {
        $admin = $request->user('super-admin');

        abort_unless($filter->super_admin_id === $admin->getKey() || $admin->hasAbility(SuperAdminAbility::ModelsManage), Response::HTTP_FORBIDDEN);

        $this->settings->deleteFilter($admin, $filter);

        return ApiResponse::noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function rule(ProviderModelImportRule $rule): array
    {
        return [
            'id' => $rule->id,
            'name' => $rule->name,
            'filter' => $rule->filter,
            'options' => $rule->options,
            'is_enabled' => $rule->is_enabled,
            'created_by' => $rule->superAdmin?->name,
            'matching_now' => $this->filter->query([...$rule->filter, 'status' => 'available'])->count(),
            'last_run_at' => $rule->last_run_at,
            'last_imported' => $rule->last_imported,
            'last_import_id' => $rule->last_import_id,
            'created_at' => $rule->created_at,
        ];
    }
}
