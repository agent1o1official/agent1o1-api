<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelAvailabilityState;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelStatus;
use Carbon\CarbonInterface;

/**
 * What one workspace gets on one channel right now (`ChannelAvailability`).
 */
final readonly class ChannelAvailabilityResult
{
    /**
     * @param  list<string>  $plans  the plans that include the channel, when the workspace's doesn't
     */
    public function __construct(
        public Channel $channel,
        public ChannelAvailabilityState $state,
        public ChannelStatus $status,
        public ?string $message = null,
        public ?ChannelBadge $badge = null,
        public array $plans = [],
        public ?CarbonInterface $launchesAt = null,
    ) {}

    public function canDeploy(): bool
    {
        return $this->state->canDeploy();
    }

    /**
     * @return array{state: string, status: string, message: ?string, badge: ?string, plans: list<string>, launches_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'state' => $this->state->value,
            'status' => $this->status->value,
            'message' => $this->message,
            'badge' => $this->badge?->value,
            'plans' => $this->plans,
            'launches_at' => $this->launchesAt?->toIso8601String(),
        ];
    }
}
