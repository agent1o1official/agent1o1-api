<?php

namespace App\Console\Commands\Channels;

use App\Services\SuperAdmin\System\SuperAdminChannelSettingsService;
use Illuminate\Console\Command;

/**
 * Run every minute: launches agent channels whose scheduled time has come
 * (their status changes, their changelog entry is published, and people
 * who asked to hear about them are told).
 */
class LaunchDueChannelsCommand extends Command
{
    protected $signature = 'channels:launch-due';

    protected $description = 'Launches agent channels whose scheduled time has come.';

    public function handle(SuperAdminChannelSettingsService $channels): int
    {
        $launched = $channels->launchDue();

        $this->info($launched === [] ? 'No channels to launch.' : 'Launched '.implode(', ', $launched).'.');

        return self::SUCCESS;
    }
}
