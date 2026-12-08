<?php

namespace App\Events\Broadcasts;

use App\Broadcasting\Channels;
use App\Broadcasting\StateEvent;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * An announcement went live, changed or ended, so open apps should refetch
 * `GET /announcements`. Deliberately content-free: whether a given member sees
 * a banner is decided by their own request, not by what was pushed.
 *
 * Wire name: `announcements.changed`.
 */
class AnnouncementsChanged extends StateEvent
{
    public function __construct(public readonly string $reason = 'changed')
    {
        parent::__construct();
    }

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::ANNOUNCEMENTS)];
    }

    public function broadcastAs(): string
    {
        return 'announcements.changed';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return ['reason' => $this->reason];
    }
}
