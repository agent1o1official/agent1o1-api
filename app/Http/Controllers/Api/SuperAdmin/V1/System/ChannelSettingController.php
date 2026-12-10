<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\System;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelStatus;
use App\Http\Controllers\Api\SuperAdmin\V1\System\Concerns\ResolvesManagedChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\System\UpdateChannelSettingRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Billing\Plan;
use App\Models\Changelog\ChangelogEntry;
use App\Models\Channels\ChannelStatusChange;
use App\Services\Channels\ChannelDoctor;
use App\Services\Channels\ChannelSettings;
use App\Services\SuperAdmin\System\ChannelAdoption;
use App\Services\SuperAdmin\System\ChannelFailureRates;
use App\Services\SuperAdmin\System\SuperAdminChannelSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The super admin's switches for each agent channel: its status (enabled,
 * beta, maintenance, coming soon, disabled), plan rules, how the app shows
 * it, its platform limits, scheduled launch and auto-pause, with what a
 * status change would touch and the history of changes.
 */
class ChannelSettingController extends Controller
{
    use ResolvesManagedChannel;

    public function __construct(
        private readonly ChannelSettings $settings,
        private readonly SuperAdminChannelSettingsService $channels,
        private readonly ChannelDoctor $doctor,
        private readonly ChannelAdoption $adoption,
        private readonly ChannelFailureRates $failures,
    ) {}

    public function index(): JsonResponse
    {
        $checks = collect($this->doctor->checks())->keyBy('channel');
        $adoption = $this->adoption->summary();

        return ApiResponse::success([
            'channels' => collect($this->settings->all())
                ->map(fn ($setting, string $channel): array => $this->present(Channel::from($channel), $checks->get($channel), $adoption[$channel] ?? null))
                ->values()
                ->all(),
            'statuses' => collect(ChannelStatus::cases())->map(fn (ChannelStatus $status): array => ['value' => $status->value, 'label' => $status->label()])->all(),
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug'])->all(),
        ]);
    }

    public function show(string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);
        $check = collect($this->doctor->checks())->firstWhere('channel', $resolved->value);

        return ApiResponse::success([
            'channel' => $this->present($resolved, $check, $this->adoption->summary()[$resolved->value] ?? null),
            'daily' => $this->adoption->daily($resolved),
            'failure_rate' => $this->failures->for($resolved),
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug'])->all(),
            'changelog_entries' => ChangelogEntry::query()->whereIn('status', ['draft', 'scheduled'])->latest()->limit(50)->get(['id', 'title', 'status'])->all(),
        ]);
    }

    public function update(UpdateChannelSettingRequest $request, string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);

        $this->channels->update(
            $request->user('super-admin'),
            $resolved,
            $request->fields(),
            $request->validated('reason'),
            $request->validated('notify', 'in_app'),
        );

        return ApiResponse::success(['channel' => $this->present($resolved)], 'Channel settings saved.');
    }

    /**
     * What moving the channel to `?status=` would touch.
     */
    public function impact(Request $request, string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);
        $validated = $request->validate(['status' => ['required', Rule::enum(ChannelStatus::class)]]);

        return ApiResponse::success($this->channels->impact($resolved, ChannelStatus::from($validated['status'])));
    }

    public function history(Request $request, string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);

        $changes = ChannelStatusChange::query()
            ->where('channel', $resolved)
            ->with('changer:id,name,email')
            ->latest('created_at')
            ->paginate($this->perPage($request));

        return ApiResponse::success([
            'changes' => collect($changes->items())->map(fn (ChannelStatusChange $change): array => [
                'id' => $change->id,
                'from_status' => $change->from_status->value,
                'to_status' => $change->to_status->value,
                'reason' => $change->reason,
                'source' => $change->source,
                'changed_by' => $change->changer === null ? null : ['id' => $change->changer->id, 'name' => $change->changer->name, 'email' => $change->changer->email],
                'affected_deployments' => $change->affected_deployments,
                'notified_workspaces' => $change->notified_workspaces,
                'created_at' => $change->created_at?->toIso8601String(),
            ])->all(),
            'meta' => ['current_page' => $changes->currentPage(), 'last_page' => $changes->lastPage(), 'total' => $changes->total()],
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $check
     * @param  array<string, mixed>|null  $adoption
     * @return array<string, mixed>
     */
    private function present(Channel $channel, ?array $check = null, ?array $adoption = null): array
    {
        $setting = $this->settings->for($channel);
        $check ??= collect($this->doctor->checks())->firstWhere('channel', $channel->value);

        return [
            'channel' => $channel->value,
            'label' => $channel->label(),
            'built' => $channel->isBuilt(),
            'status' => $this->settings->status($channel)->value,
            'status_reason' => $setting->status_reason,
            'status_set_by_system' => (bool) $setting->status_set_by_system,
            'sort_order' => $setting->sort_order,
            'badge' => $setting->badge?->value,
            'badge_until' => $setting->badge_until?->toIso8601String(),
            'badge_shown' => $this->settings->badge($channel)?->value,
            'tagline' => $setting->tagline,
            'planned' => $setting->planned ?? [],
            'messages' => [
                'coming_soon' => $setting->coming_soon_message,
                'maintenance' => $setting->maintenance_message,
                'disabled' => $setting->disabled_message,
            ],
            'allowed_plan_ids' => $this->settings->allowedPlanIds($channel) ?? [],
            'limits' => collect($this->settings->limitKeys($channel))->mapWithKeys(fn (string $key): array => [$key => [
                'value' => isset($setting->limits[$key]) ? (int) $setting->limits[$key] : null,
                'effective' => $this->settings->limit($channel, $key),
            ]])->all(),
            'launch' => [
                'available_from' => $setting->available_from?->toIso8601String(),
                'scheduled_status' => $setting->scheduled_status?->value,
                'show_launch_date' => (bool) $setting->show_launch_date,
                'changelog_entry_id' => $setting->launch_changelog_entry_id,
            ],
            'auto_pause' => [
                'enabled' => (bool) $setting->auto_pause_enabled,
                'failure_rate' => $setting->auto_pause_failure_rate ?? 50,
                'min_messages' => $setting->auto_pause_min_messages ?? 20,
                'window_minutes' => $setting->auto_pause_window_minutes ?? 15,
            ],
            'beta_workspaces' => count($this->settings->betaWorkspaceIds($channel)),
            'configuration' => $check === null ? null : [
                'status' => $check['status'],
                'missing' => $check['missing'],
                'endpoints' => $check['endpoints'],
                'notes' => $check['notes'],
            ],
            'adoption' => $adoption,
            'updated_at' => $setting->updated_at?->toIso8601String(),
        ];
    }
}
