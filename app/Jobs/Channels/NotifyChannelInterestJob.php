<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\ChannelInterest;
use App\Notifications\Agents\ChannelAvailableNotification;
use App\Services\Channels\ChannelAvailability;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Tells everyone who asked to hear about a channel ("Notify me") that it
 * can now be set up in their workspace. Only people whose workspace it is
 * open to (a beta channel: its beta workspaces) are told, once each; the
 * rest keep their request for later.
 */
class NotifyChannelInterestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public Channel $channel)
    {
        $this->onQueue(Queue::Maintenance->value);
    }

    public function handle(NotificationDispatcher $notifications, ChannelAvailability $availability): void
    {
        ChannelInterest::query()
            ->where('channel', $this->channel)
            ->whereNotNull('notify_requested_at')
            ->whereNull('notified_at')
            ->with(['workspace', 'user'])
            ->chunkById(200, function ($interests) use ($notifications, $availability): void {
                foreach ($interests as $interest) {
                    /** @var ChannelInterest $interest */
                    if ($interest->workspace === null || $interest->user === null
                        || ! $availability->for($interest->workspace, $this->channel, false)->canDeploy()) {
                        continue;
                    }

                    $notifications->dispatchTo($interest->user, new ChannelAvailableNotification($interest->workspace, $this->channel));
                    $interest->forceFill(['notified_at' => now()])->save();
                }
            });
    }
}
