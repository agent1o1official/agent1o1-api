<?php

namespace App\Enums\Channels;

/**
 * Where a channel stands for the whole platform, set by a super admin on
 * `channel_settings`. A channel with no row is `Enabled`.
 *
 * - `Enabled`: everyone may use it (within plan rules).
 * - `Beta`: only workspaces on its beta list; everyone else sees it coming soon.
 * - `Maintenance`: works as `Enabled`, with a warning that replies may be slow.
 * - `ComingSoon`: shown but locked; deployments already there are paused.
 * - `Disabled`: hidden; deployments already there are paused.
 */
enum ChannelStatus: string
{
    case Enabled = 'enabled';
    case Beta = 'beta';
    case Maintenance = 'maintenance';
    case ComingSoon = 'coming_soon';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Enabled => 'Enabled',
            self::Beta => 'Beta',
            self::Maintenance => 'Maintenance',
            self::ComingSoon => 'Coming soon',
            self::Disabled => 'Disabled',
        };
    }

    /**
     * Whether agents deployed on the channel answer, for workspaces it is
     * open to. `Beta` answers only for its beta workspaces.
     */
    public function acceptsMessages(): bool
    {
        return in_array($this, [self::Enabled, self::Beta, self::Maintenance], true);
    }

    /**
     * Whether the channel needs to be fully set up on the server before a
     * super admin may switch to this status.
     */
    public function needsConfiguration(): bool
    {
        return $this->acceptsMessages();
    }
}
