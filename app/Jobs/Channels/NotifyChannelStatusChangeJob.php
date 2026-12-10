<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\ChannelStatusChange;
use App\Models\Workspaces\Workspace;
use App\Notifications\Agents\ChannelPausedNotification;
use App\Notifications\Agents\ChannelResumedNotification;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the owners and admins of each workspace whose agents a channel
 * status change paused, or brought back, and records how many workspaces
 * were told on the change.
 */
class NotifyChannelStatusChangeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /**
     * @param  list<string>  $pausedWorkspaceIds
     * @param  list<string>  $resumedWorkspaceIds
     */
    public function __construct(
        public string $changeId,
        public Channel $channel,
        public array $pausedWorkspaceIds,
        public array $resumedWorkspaceIds,
        public ?string $message,
        public bool $sendEmail,
    ) {
        $this->onQueue(Queue::Maintenance->value);
    }

    public function handle(NotificationDispatcher $notifications): void
    {
        $told = 0;

        Workspace::query()->whereIn('id', $this->pausedWorkspaceIds)->each(function (Workspace $workspace) use ($notifications, &$told): void {
            $notifications->dispatch($notifications->ownersAndAdmins($workspace), new ChannelPausedNotification(
                $workspace, $this->channel, $this->message, $this->changeId, $this->sendEmail,
            ));
            $told++;
        });

        Workspace::query()->whereIn('id', $this->resumedWorkspaceIds)->each(function (Workspace $workspace) use ($notifications, &$told): void {
            $notifications->dispatch($notifications->ownersAndAdmins($workspace), new ChannelResumedNotification(
                $workspace, $this->channel, $this->changeId, $this->sendEmail,
            ));
            $told++;
        });

        ChannelStatusChange::query()->whereKey($this->changeId)->update(['notified_workspaces' => $told]);
    }
}
