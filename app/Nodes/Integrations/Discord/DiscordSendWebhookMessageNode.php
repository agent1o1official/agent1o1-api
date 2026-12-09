<?php

namespace App\Nodes\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Discord\DiscordWebhookClient;
use InvalidArgumentException;

/**
 * Posts through a channel's webhook URL (Channel settings > Integrations >
 * Webhooks): no bot and no connected account, which is how most notifications
 * reach Discord. The URL is the credential, so it is only ever sent to Discord.
 */
#[Node('Discord: Send Webhook Message', 'Posts a message to a channel through its webhook URL, with its own name and picture. No bot or connected account is needed.', ActionEffect::External, category: 'discord')]
class DiscordSendWebhookMessageNode implements DeclaresEffect, NodeContract
{
    use BuildsDiscordMessages;
    use DescribedByAttributes;

    protected function configFields(): array
    {
        return [
            'webhook_url' => Field::required(Field::text('Webhook URL', 'From the channel\'s settings: Integrations > Webhooks > Copy Webhook URL. Anyone with it can post, so keep it secret.', 'https://discord.com/api/webhooks/123/abc')),
            'username' => Field::text('Name to post as', 'Overrides the webhook\'s name.'),
            'avatar_url' => Field::advanced(Field::text('Picture', 'A link to the picture to post with.')),
            'thread_id' => Field::advanced(Field::text('Thread', 'Post in this thread of the channel.')),
            // A webhook can't carry buttons: only an application's own messages can.
            ...array_diff_key($this->messageFields(reply: false), ['buttons' => true]),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $url = trim((string) ($config['webhook_url'] ?? ''));

        // Only Discord's own hosts: the URL is a secret and must not be pointed anywhere else.
        if (preg_match('~^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/(?:v\d+/)?webhooks/\d{15,25}/[\w-]+$~', $url) !== 1) {
            throw new InvalidArgumentException('That is not a Discord webhook URL. Copy it from the channel\'s Integrations > Webhooks settings.');
        }

        $body = $this->messageBody($config);
        unset($body['message_reference'], $body['components']);

        if (filled($config['username'] ?? null)) {
            $body['username'] = mb_substr((string) $config['username'], 0, 80);
        }

        if (filled($config['avatar_url'] ?? null)) {
            $body['avatar_url'] = (string) $config['avatar_url'];
        }

        $thread = $this->id($config, 'thread_id', 'The thread', required: false);

        $client = DiscordWebhookClient::withToken('');
        $response = $client->ensureSuccessful($client->send('POST', $url.'?wait=true'.($thread === null ? '' : "&thread_id={$thread}"), body: array_filter($body, fn (mixed $value): bool => $value !== null)));

        return [
            'id' => $response->json('id'),
            'channel_id' => $response->json('channel_id'),
            'content' => $response->json('content'),
            'created_at' => $response->json('timestamp'),
            'webhook_id' => $response->json('webhook_id'),
        ];
    }
}
