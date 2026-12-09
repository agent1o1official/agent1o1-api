<?php

namespace App\Services\Channels\Slack;

use Agent1o1\Toolbox\Integrations\Slack\SlackUrlClient;
use Throwable;

/**
 * Answers a Slack button click through its `response_url` (Slack ignores
 * the click's own response body): privately to the clicker, or in place of
 * the message once something was decided, so nobody clicks again.
 */
class SlackResponseUrl
{
    /**
     * Only the clicker sees it.
     */
    public function tell(string $url, string $text): void
    {
        $this->send($url, ['response_type' => 'ephemeral', 'replace_original' => false, 'text' => $text]);
    }

    /**
     * The message keeps its text (`$blocks`, its buttons removed) and shows
     * the outcome where the buttons were.
     *
     * @param  array<mixed>  $blocks  the clicked message's blocks, as Slack sent them
     */
    public function settle(string $url, string $outcome, array $blocks = []): void
    {
        $kept = array_values(array_filter($blocks, fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) !== 'actions'));

        $this->send($url, [
            'replace_original' => true,
            'text' => $outcome,
            'blocks' => [...$kept, ['type' => 'context', 'elements' => [['type' => 'mrkdwn', 'text' => $outcome]]]],
        ]);
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function send(string $url, array $message): void
    {
        // Only ever Slack's own hooks: the URL comes in a signed request,
        // but nothing is posted anywhere else.
        if (! str_starts_with($url, 'https://hooks.slack.com/')) {
            return;
        }

        try {
            SlackUrlClient::withToken('')->withTimeout(10)->send('POST', $url, body: $message);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
