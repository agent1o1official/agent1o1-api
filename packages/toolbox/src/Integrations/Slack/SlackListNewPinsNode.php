<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * The messages pinned in a channel, most recently pinned first. As a flow
 * trigger it starts a run when something new is pinned; Slack's `pin_added`
 * event brings the check forward, so it does not wait for the timer.
 */
#[Node('List Pinned Messages', 'Lists the messages pinned in a channel, most recently pinned first.', ActionEffect::Read)]
#[Trigger('Slack: Message pinned', 'Starts the flow when someone pins a message in the channel.', itemsPath: 'pins', pollMinutes: 15, newestFirst: true)]
class SlackListNewPinsNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'The channel to watch. Pick one, or enter a channel ID.', 'C0123456789')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->get($run, 'pins.list', $config, ['channel' => $config['channel']]);
        $pins = [];

        foreach ((array) ($response['items'] ?? []) as $pin) {
            if (! is_array($pin) || ($pin['type'] ?? null) !== 'message' || ! isset($pin['message']['ts'])) {
                continue;
            }

            $pins[] = array_filter([
                'channel' => $config['channel'],
                'ts' => $pin['message']['ts'],
                'text' => $pin['message']['text'] ?? null,
                'user' => $pin['message']['user'] ?? null,
                'permalink' => $pin['message']['permalink'] ?? null,
                'pinned_by' => $pin['created_by'] ?? null,
                'pinned_at' => $pin['created'] ?? null,
            ], fn (mixed $value): bool => $value !== null);
        }

        // Slack's order is not promised, so put the latest pins first.
        usort($pins, fn (array $a, array $b): int => ($b['pinned_at'] ?? 0) <=> ($a['pinned_at'] ?? 0));

        return ['pins' => $pins];
    }

    /**
     * A message and the moment it was pinned: pinning it again later is new.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['ts'] ?? '').':'.($item['pinned_at'] ?? '');
    }
}
