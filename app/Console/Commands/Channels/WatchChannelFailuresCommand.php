<?php

namespace App\Console\Commands\Channels;

use App\Services\SuperAdmin\System\ChannelFailureRates;
use Illuminate\Console\Command;

/**
 * Run every few minutes: puts agent channels with auto-pause on into
 * maintenance while their replies fail too often, and back once they
 * recover (`ChannelFailureRates`).
 */
class WatchChannelFailuresCommand extends Command
{
    protected $signature = 'channels:watch-failures';

    protected $description = 'Moves agent channels into, and out of, maintenance on their reply failure rate.';

    public function handle(ChannelFailureRates $rates): int
    {
        $result = $rates->watch();

        $this->info('Into maintenance: '.($result['paused'] === [] ? 'none' : implode(', ', $result['paused']))
            .'. Recovered: '.($result['recovered'] === [] ? 'none' : implode(', ', $result['recovered'])).'.');

        return self::SUCCESS;
    }
}
