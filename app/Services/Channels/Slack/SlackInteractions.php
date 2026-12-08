<?php

namespace App\Services\Channels\Slack;

use App\Contracts\Channels\SlackWorkspace;
use App\Services\Channels\ChannelButtons;
use Illuminate\Database\Eloquent\Model;

/**
 * A button click on a Slack app's message (the platform's or an agent's
 * own), handed to `ChannelButtons`. Slack ignores the click's response
 * body, so the outcome goes to its `response_url`.
 */
class SlackInteractions
{
    public function __construct(
        private readonly ChannelButtons $buttons,
        private readonly SlackAdapter $slack,
        private readonly SlackResponseUrl $responses,
    ) {}

    /**
     * @param  array<string, mixed>  $payload  Slack's `block_actions` payload
     */
    public function handle(SlackWorkspace&Model $connection, array $payload): void
    {
        // A link button (a link preview's "Open in Agent1o1") only opens its URL.
        if (isset($payload['actions'][0]['url'])) {
            return;
        }

        $responseUrl = (string) ($payload['response_url'] ?? '');
        $value = (string) ($payload['actions'][0]['value'] ?? '');
        $slackUserId = (string) ($payload['user']['id'] ?? '');

        if ($value === '' || $slackUserId === '') {
            $this->responses->tell($responseUrl, 'This button has expired.');

            return;
        }

        $outcome = $this->buttons->click($connection, $this->slack, $slackUserId, $value, "<@{$slackUserId}>");

        if (! $outcome->settled) {
            $this->responses->tell($responseUrl, $outcome->text);

            return;
        }

        $this->responses->settle($responseUrl, $outcome->text, $outcome->keepMessage ? (array) ($payload['message']['blocks'] ?? []) : []);
    }
}
