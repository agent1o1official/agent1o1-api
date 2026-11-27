<?php

namespace App\Enums\Channels;

/**
 * What one workspace gets on a channel right now (`ChannelAvailability`):
 * the platform's status, its beta list and its plan rules put together.
 */
enum ChannelAvailabilityState: string
{
    /** Usable: set up new deployments, existing ones answer. */
    case Available = 'available';

    /** Usable, with a warning that replies may be slow. */
    case Maintenance = 'maintenance';

    /** Shown but locked. */
    case ComingSoon = 'coming_soon';

    /** The workspace's plan doesn't include it. */
    case UpgradeRequired = 'upgrade_required';

    /** The workspace has deployments there, but the platform has paused them. */
    case Paused = 'paused';

    /** Not shown at all. */
    case Hidden = 'hidden';

    public function canDeploy(): bool
    {
        return $this === self::Available || $this === self::Maintenance;
    }
}
