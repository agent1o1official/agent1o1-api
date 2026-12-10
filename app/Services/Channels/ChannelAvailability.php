<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelAvailabilityState;
use App\Enums\Channels\ChannelStatus;
use App\Models\Billing\Plan;
use App\Models\Channels\ChannelDeployment;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * What a workspace gets on each channel, from the platform's switches
 * (`ChannelSettings`): its status, its beta list and the plans it is on.
 * Checked in this order:
 *
 * 1. Disabled: hidden, or paused where the workspace has deployments.
 * 2. Coming soon, or in beta for a workspace not on the list: coming soon,
 *    or paused where it has deployments.
 * 3. Not on the workspace's plan: upgrade required, or paused where it has
 *    deployments.
 * 4. Maintenance: usable, with a warning.
 * 5. Otherwise available.
 *
 * Every check of whether a channel may be set up, or may answer, goes
 * through here.
 */
class ChannelAvailability
{
    /**
     * Plans looked up this request, by workspace id.
     *
     * @var array<string, Plan|null>
     */
    private array $plans = [];

    public function __construct(private readonly ChannelSettings $settings) {}

    public function for(Workspace $workspace, Channel $channel, ?bool $hasDeployments = null): ChannelAvailabilityResult
    {
        $hasDeployments ??= ChannelDeployment::query()
            ->where('workspace_id', $workspace->id)
            ->where('channel', $channel)
            ->exists();

        $setting = $this->settings->for($channel);
        $status = $this->settings->status($channel);
        $badge = $this->settings->badge($channel);
        $launchesAt = $setting->show_launch_date ? $setting->available_from : null;
        $result = fn (ChannelAvailabilityState $state, ?string $message = null, array $plans = []): ChannelAvailabilityResult => new ChannelAvailabilityResult(
            $channel, $state, $status, $message, $badge, $plans, $state === ChannelAvailabilityState::ComingSoon ? $launchesAt : null,
        );

        if ($status === ChannelStatus::Disabled) {
            return $result($hasDeployments ? ChannelAvailabilityState::Paused : ChannelAvailabilityState::Hidden, $this->settings->message($channel));
        }

        if ($status === ChannelStatus::ComingSoon
            || ($status === ChannelStatus::Beta && ! $this->settings->isBetaWorkspace($channel, $workspace->id))) {
            return $result(
                $hasDeployments ? ChannelAvailabilityState::Paused : ChannelAvailabilityState::ComingSoon,
                $this->settings->message($channel, ChannelStatus::ComingSoon),
            );
        }

        if (! $this->planAllows($workspace, $channel)) {
            $plans = $this->planNames($channel);

            return $result(
                $hasDeployments ? ChannelAvailabilityState::Paused : ChannelAvailabilityState::UpgradeRequired,
                "{$channel->label()} is available on ".($plans === [] ? 'other plans' : implode(', ', $plans)).'. Upgrade to use it.',
                $plans,
            );
        }

        if ($status === ChannelStatus::Maintenance) {
            return $result(ChannelAvailabilityState::Maintenance, $this->settings->message($channel));
        }

        return $result(ChannelAvailabilityState::Available);
    }

    /**
     * Every external channel for the workspace, in the app's order.
     *
     * @return array<string, ChannelAvailabilityResult> by channel value
     */
    public function forWorkspace(Workspace $workspace): array
    {
        $deployed = ChannelDeployment::query()
            ->where('workspace_id', $workspace->id)
            ->distinct()
            ->pluck('channel')
            ->map(fn (mixed $channel): string => $channel instanceof Channel ? $channel->value : (string) $channel)
            ->all();

        $results = [];

        foreach (array_keys($this->settings->all()) as $value) {
            $results[$value] = $this->for($workspace, Channel::from($value), in_array($value, $deployed, true));
        }

        return $results;
    }

    /**
     * Whether a deployment may answer, as far as the platform is concerned
     * (its own `enabled` switch aside).
     */
    public function canReceive(ChannelDeployment $deployment): bool
    {
        $status = $this->settings->status($deployment->channel);

        if (! $status->acceptsMessages()) {
            return false;
        }

        if ($status === ChannelStatus::Beta && ! $this->settings->isBetaWorkspace($deployment->channel, $deployment->workspace_id)) {
            return false;
        }

        if ($this->settings->allowedPlanIds($deployment->channel) === null) {
            return true;
        }

        $workspace = $deployment->workspace;

        return $workspace !== null && $this->planAllows($workspace, $deployment->channel);
    }

    /**
     * Refuses (422) setting the channel up in the workspace unless it is open to it.
     */
    public function ensureDeployable(Workspace $workspace, Channel $channel): void
    {
        $availability = $this->for($workspace, $channel, false);

        if (! $availability->canDeploy()) {
            throw new HttpException(422, $availability->message ?? "{$channel->label()} isn't available.");
        }
    }

    /**
     * Narrows a deployment query to the ones the platform lets answer: not
     * on a closed channel, and on a beta channel only for its beta
     * workspaces. Plan rules need the workspace's plan, so they are checked
     * per message instead (`canReceive`).
     *
     * @param  Builder<ChannelDeployment>  $query
     */
    public function constrainReceiving(Builder $query): void
    {
        $rules = $this->settings->receivingRules();
        $channelColumn = $query->qualifyColumn('channel');
        $workspaceColumn = $query->qualifyColumn('workspace_id');

        if ($rules['closed'] !== []) {
            $query->whereNotIn($channelColumn, $rules['closed']);
        }

        foreach ($rules['beta'] as $channel => $workspaceIds) {
            $query->where(fn (Builder $inner) => $inner->where($channelColumn, '!=', $channel)->orWhereIn($workspaceColumn, $workspaceIds));
        }
    }

    private function planAllows(Workspace $workspace, Channel $channel): bool
    {
        $allowed = $this->settings->allowedPlanIds($channel);

        if ($allowed === null) {
            return true;
        }

        if (! array_key_exists($workspace->id, $this->plans)) {
            $this->plans[$workspace->id] = $workspace->currentPlan();
        }

        $plan = $this->plans[$workspace->id];

        return $plan !== null && in_array((string) $plan->id, $allowed, true);
    }

    /**
     * @return list<string>
     */
    private function planNames(Channel $channel): array
    {
        $ids = $this->settings->allowedPlanIds($channel) ?? [];

        return Plan::query()->whereIn('id', $ids)->orderBy('sort_order')->pluck('name')->map(fn (mixed $name): string => (string) $name)->values()->all();
    }
}
