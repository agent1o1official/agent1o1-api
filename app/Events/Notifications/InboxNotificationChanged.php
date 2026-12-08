<?php

namespace App\Events\Notifications;

use App\Broadcasting\Channels;
use App\Broadcasting\StateEvent;
use App\Http\Resources\Api\Internal\V1\Notifications\NotificationResource;
use App\Models\Notifications\InboxNotification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Model;

/**
 * A notification landed in a member's inbox, or a grouped one repeated
 * (`grouped`). Carries the same shape `GET /notifications` returns, so an
 * open app can put it straight into its list without refetching.
 *
 * Sent on the member's own private channel (`App.Models.User.{id}`).
 * Wire name: `inbox.notification`.
 */
class InboxNotificationChanged extends StateEvent
{
    public function __construct(
        public readonly Model $notifiable,
        public readonly InboxNotification $notification,
        public readonly bool $grouped,
    ) {
        parent::__construct();
    }

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::user($this->notifiable))];
    }

    public function broadcastAs(): string
    {
        return 'inbox.notification';
    }

    /**
     * @return array{notification: array<string, mixed>, grouped: bool}
     */
    protected function payload(): array
    {
        return [
            'notification' => NotificationResource::make($this->notification)->resolve(),
            'grouped' => $this->grouped,
        ];
    }
}
