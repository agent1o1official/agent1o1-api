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
 * Reactions people have added to recent messages in a channel. As a flow
 * trigger it starts a run for each new reaction, instantly through Slack's
 * Events API and otherwise by checking on a timer.
 *
 * One item per message, emoji and person, so push and poll name the same
 * reaction the same way (`ts:emoji:user`).
 */
#[Node('Reactions', 'Lists the reactions people added to recent messages in a Slack channel.', ActionEffect::Read)]
#[Trigger('Slack: Reaction added', 'Starts the flow when someone reacts to a message in the channel.', itemsPath: 'reactions', pollMinutes: 1, newestFirst: true)]
class SlackReactionAddedNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'The channel to watch. Pick one, or enter a channel ID.', 'C0123456789')),
            'emoji' => Field::list('Emoji', 'Only these reactions, by name without colons (white_check_mark, eyes). Leave empty for any reaction.', 'white_check_mark'),
            'limit' => Field::integer('Messages to look at', 'How many recent messages to check for reactions.', 100, 1, 1000),
        ];
    }

    /**
     * One entry per reaction a person added to a recent message.
     */
    public function execute(RunContext $run, array $config, array $context): array
    {
        $history = $this->get($run, 'conversations.history', $config, array_filter([
            'channel' => $config['channel'],
            'limit' => $config['limit'] ?? null,
        ], fn ($value) => $value !== null));

        $reactions = [];

        foreach ((array) ($history['messages'] ?? []) as $message) {
            foreach ((array) ($message['reactions'] ?? []) as $reaction) {
                foreach ((array) ($reaction['users'] ?? []) as $user) {
                    $reactions[] = array_filter([
                        'ts' => $message['ts'] ?? null,
                        'channel' => $config['channel'],
                        'emoji' => $reaction['name'] ?? null,
                        'user' => $user,
                        'text' => $message['text'] ?? null,
                        'thread_ts' => $message['thread_ts'] ?? null,
                    ], fn ($value) => $value !== null);
                }
            }
        }

        return ['reactions' => $reactions];
    }

    /**
     * The reactions, narrowed to the chosen emoji when there are any.
     */
    public function triggerItems(array $output, array $config): array
    {
        $wanted = array_values(array_filter(array_map(
            fn (mixed $name): string => trim((string) $name, ": \t\n\r"),
            (array) ($config['emoji'] ?? []),
        )));

        return array_values(array_filter(
            (array) ($output['reactions'] ?? []),
            fn (mixed $item): bool => is_array($item)
                && filled($item['emoji'] ?? null)
                && ($wanted === [] || in_array($item['emoji'], $wanted, true)),
        ));
    }

    /**
     * Wider than the node's default so a burst is not cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => max((int) ($config['limit'] ?? 0), 200)];
    }

    /**
     * Message, emoji and person: the same name push gives the reaction.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['ts'] ?? '').':'.($item['emoji'] ?? '').':'.($item['user'] ?? '');
    }
}
