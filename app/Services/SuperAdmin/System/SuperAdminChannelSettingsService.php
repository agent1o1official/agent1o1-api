<?php

namespace App\Services\SuperAdmin\System;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelStatus;
use App\Jobs\Channels\NotifyChannelInterestJob;
use App\Jobs\Channels\NotifyChannelStatusChangeJob;
use App\Models\Billing\Plan;
use App\Models\Changelog\ChangelogEntry;
use App\Models\Channels\ChannelBetaWorkspace;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelInterest;
use App\Models\Channels\ChannelSetting;
use App\Models\Channels\ChannelStatusChange;
use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Workspaces\Workspace;
use App\Services\Changelog\ChangelogService;
use App\Services\Channels\ChannelDoctor;
use App\Services\Channels\ChannelSettings;
use App\Services\SuperAdmin\Alerts\SuperAdminAlerter;
use App\Services\SuperAdmin\Audit\SuperAdminAuditLogger;
use BackedEnum;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The super admin's switches for each agent channel (see `ChannelSettings`).
 * Every status change, whoever makes it (a super admin, a scheduled launch,
 * the failure watch), goes through `changeStatus()`: it is recorded in the
 * channel's history, audited, raises an alert, can tell the workspaces it
 * pauses or brings back, and tells people who asked to hear about it once
 * it opens. Deployments are never deleted: a paused channel answers again
 * when it is back.
 */
class SuperAdminChannelSettingsService
{
    /** Who to tell about a status change: nobody, in-app, or in-app and email. */
    public const array NOTIFY_OPTIONS = ['none', 'in_app', 'email'];

    /** The fields `update()` takes, besides the status, reason and who to tell. */
    public const array FIELDS = [
        'sort_order', 'badge', 'badge_until', 'tagline', 'planned', 'coming_soon_message', 'maintenance_message',
        'disabled_message', 'allowed_plan_ids', 'limits', 'available_from', 'scheduled_status', 'show_launch_date',
        'launch_changelog_entry_id', 'auto_pause_enabled', 'auto_pause_failure_rate', 'auto_pause_min_messages',
        'auto_pause_window_minutes',
    ];

    /** Days a "New" badge shows after a scheduled launch. */
    public const int LAUNCH_BADGE_DAYS = 30;

    public function __construct(
        private readonly ChannelSettings $settings,
        private readonly ChannelDoctor $doctor,
        private readonly SuperAdminAuditLogger $audit,
        private readonly SuperAdminAlerter $alerter,
        private readonly ChangelogService $changelog,
    ) {}

    /**
     * Changes the channel's switches and, when `status` is given and differs,
     * its status (`changeStatus()`).
     *
     * @param  array<string, mixed>  $data  any of `FIELDS`, and `status`
     */
    public function update(SuperAdmin $actor, Channel $channel, array $data, string $reason, string $notify = 'in_app'): ChannelSetting
    {
        $this->assertManageable($channel);
        $fields = array_intersect_key($data, array_flip(self::FIELDS));
        $this->validateFields($channel, $fields);

        if ($fields !== []) {
            $setting = ChannelSetting::query()->firstOrNew(['channel' => $channel]);
            $before = $this->snapshot($channel);

            if (array_key_exists('available_from', $fields)) {
                $fields['launch_scheduled_by'] = $fields['available_from'] === null ? null : $actor->id;
            }

            DB::transaction(function () use ($actor, $setting, $fields, $reason, $channel, $before): void {
                $setting->fill([...$fields, 'updated_by' => $actor->id])->save();

                $this->audit->record($actor, 'system.channel.updated', $setting, $before, $this->snapshot($channel), $reason);
            });
        }

        $status = isset($data['status']) ? ChannelStatus::from($data['status'] instanceof ChannelStatus ? $data['status']->value : (string) $data['status']) : null;

        if ($status !== null && $status !== $this->settings->status($channel)) {
            $this->changeStatus($channel, $status, $reason, $actor, ChannelStatusChange::SOURCE_ADMIN, $notify);
        }

        return $this->settings->for($channel);
    }

    /**
     * Moves the channel to `$to`. Refuses a status that takes messages while
     * the channel isn't fully set up on this server (`ChannelDoctor`).
     */
    public function changeStatus(
        Channel $channel,
        ChannelStatus $to,
        string $reason,
        ?SuperAdmin $actor,
        string $source = ChannelStatusChange::SOURCE_ADMIN,
        string $notify = 'in_app',
    ): ChannelStatusChange {
        $this->assertManageable($channel);
        $from = $this->settings->status($channel);

        if ($to->needsConfiguration() && ($problem = $this->configurationProblem($channel)) !== null) {
            throw new HttpException(422, $problem);
        }

        $effect = $this->effect($channel, $from, $to);
        $setting = ChannelSetting::query()->firstOrNew(['channel' => $channel]);

        $change = DB::transaction(function () use ($channel, $from, $to, $reason, $actor, $source, $effect, $setting): ChannelStatusChange {
            $setting->fill([
                'status' => $to,
                'status_reason' => $reason,
                'status_set_by_system' => $source === ChannelStatusChange::SOURCE_AUTO_PAUSE,
                'updated_by' => $actor->id ?? $setting->updated_by,
            ])->save();

            $change = ChannelStatusChange::query()->create([
                'channel' => $channel,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'source' => $source,
                'changed_by' => $actor?->id,
                'affected_deployments' => $effect['deployments'],
            ]);

            $this->audit->record(
                $actor,
                'system.channel.status_changed',
                $setting,
                ['channel' => $channel->value, 'status' => $from->value],
                ['channel' => $channel->value, 'status' => $to->value, 'source' => $source, 'affected_deployments' => $effect['deployments']],
                $reason,
                $actor === null ? "system:{$source}" : null,
            );

            return $change;
        });

        $this->alerter->raise(
            'channel_status_changed',
            "{$channel->label()} went from {$from->label()} to {$to->label()}: {$reason}",
            ['by' => $actor->email ?? $source, 'affected_deployments' => $effect['deployments'], 'notified' => $notify],
        );

        if ($notify !== 'none' && ($effect['paused'] !== [] || $effect['resumed'] !== [])) {
            NotifyChannelStatusChangeJob::dispatch(
                $change->id,
                $channel,
                $effect['paused'],
                $effect['resumed'],
                $this->settings->message($channel, $to),
                $notify === 'email',
            );
        }

        if (! $this->opensToAnyone($from) && $this->opensToAnyone($to)) {
            NotifyChannelInterestJob::dispatch($channel);
        }

        return $change;
    }

    /**
     * What moving the channel to `$to` would touch: the live deployments it
     * pauses or brings back, their workspaces and agents, and recent
     * conversations on them.
     *
     * @return array{channel: string, from: string, to: string, deployments: int, paused: array{deployments: int, workspaces: int, agents: int}, resumed: array{deployments: int, workspaces: int}, conversations_last_7_days: int, workspaces_sample: list<array{id: string, name: string}>, configuration_problem: ?string}
     */
    public function impact(Channel $channel, ChannelStatus $to): array
    {
        $this->assertManageable($channel);
        $from = $this->settings->status($channel);
        $effect = $this->effect($channel, $from, $to);

        $paused = ChannelDeployment::query()->where('channel', $channel)->where('enabled', true)->whereIn('workspace_id', $effect['paused']);

        return [
            'channel' => $channel->value,
            'from' => $from->value,
            'to' => $to->value,
            'deployments' => $effect['deployments'],
            'paused' => [
                'deployments' => (clone $paused)->count(),
                'workspaces' => count($effect['paused']),
                'agents' => (clone $paused)->distinct()->count('agent_id'),
            ],
            'resumed' => [
                'deployments' => ChannelDeployment::query()->where('channel', $channel)->where('enabled', true)->whereIn('workspace_id', $effect['resumed'])->count(),
                'workspaces' => count($effect['resumed']),
            ],
            'conversations_last_7_days' => DB::table('channel_conversations')
                ->where('channel', $channel->value)
                ->whereIn('workspace_id', $effect['paused'])
                ->where('last_inbound_at', '>=', now()->subDays(7))
                ->count(),
            'workspaces_sample' => Workspace::query()->whereIn('id', $effect['paused'])->orderBy('name')->limit(10)->get(['id', 'name'])
                ->map(fn (Workspace $workspace): array => ['id' => $workspace->id, 'name' => $workspace->name])
                ->all(),
            'configuration_problem' => $to->needsConfiguration() ? $this->configurationProblem($channel) : null,
        ];
    }

    public function addBetaWorkspace(SuperAdmin $actor, Channel $channel, Workspace $workspace, ?string $note, string $reason, string $notify = 'in_app'): ChannelBetaWorkspace
    {
        $this->assertManageable($channel);
        $wasIn = $this->settings->isBetaWorkspace($channel, $workspace->id);

        $row = DB::transaction(function () use ($actor, $channel, $workspace, $note, $reason): ChannelBetaWorkspace {
            $row = ChannelBetaWorkspace::query()->updateOrCreate(
                ['channel' => $channel, 'workspace_id' => $workspace->id],
                ['note' => $note, 'added_by' => $actor->id],
            );

            $this->audit->record($actor, 'system.channel.beta_added', $row, null, ['channel' => $channel->value, 'workspace_id' => $workspace->id, 'note' => $note], $reason);

            return $row;
        });

        if (! $wasIn && $this->settings->status($channel) === ChannelStatus::Beta) {
            $this->notifyBetaChange($channel, $workspace, false, $reason, $actor, $notify);
            NotifyChannelInterestJob::dispatch($channel);
        }

        return $row;
    }

    public function removeBetaWorkspace(SuperAdmin $actor, Channel $channel, Workspace $workspace, string $reason, string $notify = 'in_app'): void
    {
        $this->assertManageable($channel);
        $row = ChannelBetaWorkspace::query()->where('channel', $channel)->where('workspace_id', $workspace->id)->first();

        if ($row === null) {
            throw new HttpException(404, "{$workspace->name} isn't in the {$channel->label()} beta.");
        }

        DB::transaction(function () use ($actor, $row, $channel, $workspace, $reason): void {
            $row->delete();

            $this->audit->record($actor, 'system.channel.beta_removed', $row, ['channel' => $channel->value, 'workspace_id' => $workspace->id], null, $reason);
        });

        if ($this->settings->status($channel) === ChannelStatus::Beta) {
            $this->notifyBetaChange($channel, $workspace, true, $reason, $actor, $notify);
        }
    }

    /**
     * Tells everyone waiting on the channel that it is ready where it is
     * open to them, now rather than at the next status change.
     */
    public function notifyInterested(SuperAdmin $actor, Channel $channel, string $reason): int
    {
        $this->assertManageable($channel);

        $waiting = ChannelInterest::query()->where('channel', $channel)->whereNotNull('notify_requested_at')->whereNull('notified_at')->count();

        $this->audit->record($actor, 'system.channel.interest_notified', null, null, ['channel' => $channel->value, 'waiting' => $waiting], $reason);

        NotifyChannelInterestJob::dispatch($channel);

        return $waiting;
    }

    /**
     * Launches every channel whose scheduled time has come: its status
     * changes to the scheduled one, its changelog entry is published, it
     * gets a "New" badge for a while, and the schedule is cleared.
     *
     * @return list<string> the channels launched
     */
    public function launchDue(): array
    {
        $launched = [];

        $due = ChannelSetting::query()
            ->whereNotNull('available_from')
            ->whereNotNull('scheduled_status')
            ->where('available_from', '<=', now())
            ->with(['launchScheduler', 'launchChangelogEntry'])
            ->get();

        foreach ($due as $setting) {
            try {
                $this->launch($setting);
                $launched[] = $setting->channel->value;
            } catch (HttpException $e) {
                $this->alerter->raise('channel_status_changed', "The scheduled launch of {$setting->channel->label()} failed: {$e->getMessage()}");
                $setting->forceFill(['available_from' => null, 'scheduled_status' => null])->save();
            }
        }

        return $launched;
    }

    /**
     * Why the channel can't take messages on this server, or null when it
     * is fully set up.
     */
    public function configurationProblem(Channel $channel): ?string
    {
        if (! $channel->isBuilt()) {
            return "{$channel->label()} isn't built yet: agents can't be reached on it, so it can't be switched on.";
        }

        $check = collect($this->doctor->checks())->firstWhere('channel', $channel->value);

        if ($check === null || $check['status'] === 'ok') {
            return null;
        }

        return "{$channel->label()} isn't set up on this server yet. Missing: ".implode(', ', $check['missing']).'.';
    }

    private function launch(ChannelSetting $setting): void
    {
        $actor = $setting->launchScheduler;
        $channel = $setting->channel;

        if ($setting->scheduled_status !== $this->settings->status($channel)) {
            $this->changeStatus($channel, $setting->scheduled_status, 'Scheduled launch', $actor, ChannelStatusChange::SOURCE_SCHEDULE);
        }

        $entry = $setting->launchChangelogEntry;

        if ($entry instanceof ChangelogEntry && $actor !== null) {
            $this->changelog->publish($actor, $entry);
        }

        $setting->refresh()->forceFill([
            'available_from' => null,
            'scheduled_status' => null,
            'badge' => $setting->badge ?? ChannelBadge::New,
            'badge_until' => $setting->badge === null ? now()->addDays(self::LAUNCH_BADGE_DAYS) : $setting->badge_until,
        ])->save();
    }

    private function notifyBetaChange(Channel $channel, Workspace $workspace, bool $paused, string $reason, SuperAdmin $actor, string $notify): void
    {
        $hasLive = ChannelDeployment::query()->where('workspace_id', $workspace->id)->where('channel', $channel)->where('enabled', true)->exists();

        if (! $hasLive || $notify === 'none') {
            return;
        }

        $change = ChannelStatusChange::query()->create([
            'channel' => $channel,
            'from_status' => ChannelStatus::Beta,
            'to_status' => ChannelStatus::Beta,
            'reason' => ($paused ? "Removed {$workspace->name} from the beta: " : "Added {$workspace->name} to the beta: ").$reason,
            'source' => ChannelStatusChange::SOURCE_ADMIN,
            'changed_by' => $actor->id,
            'affected_deployments' => ChannelDeployment::query()->where('workspace_id', $workspace->id)->where('channel', $channel)->where('enabled', true)->count(),
        ]);

        NotifyChannelStatusChangeJob::dispatch(
            $change->id,
            $channel,
            $paused ? [$workspace->id] : [],
            $paused ? [] : [$workspace->id],
            $paused ? $this->settings->message($channel, ChannelStatus::ComingSoon) : null,
            $notify === 'email',
        );
    }

    /**
     * Which workspaces with live deployments on the channel stop, or start,
     * being answered when its status moves from `$from` to `$to`. Plan rules
     * don't change with the status, so they are left out.
     *
     * @return array{deployments: int, paused: list<string>, resumed: list<string>}
     */
    private function effect(Channel $channel, ChannelStatus $from, ChannelStatus $to): array
    {
        $counts = ChannelDeployment::query()
            ->where('channel', $channel)
            ->where('enabled', true)
            ->whereHas('agent')
            ->selectRaw('workspace_id, count(*) as aggregate')
            ->groupBy('workspace_id')
            ->pluck('aggregate', 'workspace_id');

        $paused = [];
        $resumed = [];
        $deployments = 0;

        foreach ($counts as $workspaceId => $count) {
            $before = $this->answersUnder($channel, $from, (string) $workspaceId);
            $after = $this->answersUnder($channel, $to, (string) $workspaceId);

            if ($before && ! $after) {
                $paused[] = (string) $workspaceId;
                $deployments += (int) $count;
            } elseif (! $before && $after) {
                $resumed[] = (string) $workspaceId;
                $deployments += (int) $count;
            }
        }

        return ['deployments' => $deployments, 'paused' => $paused, 'resumed' => $resumed];
    }

    private function answersUnder(Channel $channel, ChannelStatus $status, string $workspaceId): bool
    {
        return $status->acceptsMessages()
            && ($status !== ChannelStatus::Beta || $this->settings->isBetaWorkspace($channel, $workspaceId));
    }

    /**
     * Whether a status lets workspaces that aren't on a beta list set the channel up.
     */
    private function opensToAnyone(ChannelStatus $status): bool
    {
        return $status->acceptsMessages();
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function validateFields(Channel $channel, array $fields): void
    {
        if (isset($fields['limits']) && is_array($fields['limits'])) {
            $unknown = array_diff(array_keys($fields['limits']), $this->settings->limitKeys($channel));

            if ($unknown !== []) {
                throw new HttpException(422, "{$channel->label()} has no limit called ".implode(', ', $unknown).'.');
            }
        }

        if (! empty($fields['allowed_plan_ids'])) {
            $known = Plan::query()->whereIn('id', $fields['allowed_plan_ids'])->count();

            if ($known !== count(array_unique($fields['allowed_plan_ids']))) {
                throw new HttpException(422, 'One of those plans does not exist.');
            }
        }

        if (($fields['available_from'] ?? null) !== null && ($fields['scheduled_status'] ?? $this->settings->for($channel)->scheduled_status) === null) {
            throw new HttpException(422, 'Pick the status the channel launches into.');
        }

        $scheduled = $fields['scheduled_status'] ?? null;

        if ($scheduled !== null && ! $channel->isBuilt() && ChannelStatus::from($scheduled instanceof ChannelStatus ? $scheduled->value : (string) $scheduled)->acceptsMessages()) {
            throw new HttpException(422, "{$channel->label()} isn't built yet, so it can't be scheduled to launch.");
        }
    }

    private function assertManageable(Channel $channel): void
    {
        if (! $channel->isExternal()) {
            throw new HttpException(404, "{$channel->label()} isn't a channel agents are deployed to.");
        }
    }

    /**
     * The switches as they stand, for the audit log.
     *
     * @return array<string, mixed>
     */
    private function snapshot(Channel $channel): array
    {
        $setting = $this->settings->for($channel);

        return [
            'channel' => $channel->value,
            ...collect(self::FIELDS)->mapWithKeys(fn (string $field): array => [$field => $setting->getAttribute($field) instanceof BackedEnum ? $setting->getAttribute($field)->value : $setting->getAttribute($field)])->all(),
        ];
    }
}
