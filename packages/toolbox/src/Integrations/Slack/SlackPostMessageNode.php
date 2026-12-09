<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Post Message', 'Posts a message to a Slack channel, optionally as a thread reply.', ActionEffect::External)]
class SlackPostMessageNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'The channel to use. Pick one, or enter a channel ID.', 'C0123456789')),
            'text' => Field::required(Field::textarea('Message', 'Supports Slack mrkdwn and {{templates}}.', 'Hello from my workflow!')),
            'thread_ts' => Field::advanced(Field::text('Reply in thread', 'The parent message timestamp (ts) to reply under.', '1700000000.000100')),
            'reply_broadcast' => Field::advanced(Field::boolean('Also show in the channel', 'For a reply in a thread: also post it to the channel.')),
            'unfurl_links' => Field::advanced(Field::boolean('Show link previews', 'Turn off to post links without previews.', true)),
            'blocks' => Field::advanced(Field::json('Blocks', 'Rich layout as a list of Slack Block Kit blocks. The message text is then the fallback shown in notifications.', 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'chat.postMessage', $config, array_filter([
            'channel' => $config['channel'],
            'text' => $config['text'],
            'thread_ts' => $config['thread_ts'] ?? null,
            // Only sent when it differs from Slack's own default.
            'reply_broadcast' => ($config['reply_broadcast'] ?? false) && filled($config['thread_ts'] ?? null) ? true : null,
            'unfurl_links' => ($config['unfurl_links'] ?? true) === false ? false : null,
            'blocks' => filled($config['blocks'] ?? null) ? $config['blocks'] : null,
        ], fn ($value) => $value !== null));
    }
}
