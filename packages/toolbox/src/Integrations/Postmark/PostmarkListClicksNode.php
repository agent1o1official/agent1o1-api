<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Clicks', 'Lists link clicks in your email, newest first. As a trigger it starts the flow for each click.', ActionEffect::Read)]
#[Trigger('Postmark: Link clicked', 'Starts the flow when someone clicks a link in an email you sent (needs link tracking on). Instant, with a check every few minutes.', itemsPath: 'clicks', newestFirst: true)]
class PostmarkListClicksNode extends AbstractPostmarkNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'recipient' => Field::advanced(Field::text('To address')),
            'tag' => Field::advanced(Field::text('Tag')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $clicks = $this->listAll($run, $config, '/messages/outbound/clicks', 'Clicks', [
            'recipient' => filled($config['recipient'] ?? null) ? trim((string) $config['recipient']) : null,
            'tag' => filled($config['tag'] ?? null) ? trim((string) $config['tag']) : null,
        ], $this->limit($config, 50));

        return ['clicks' => array_map(fn (array $click): array => ['message_id' => $click['MessageID'] ?? null, 'recipient' => $click['Recipient'] ?? null, 'clicked_at' => $click['ReceivedAt'] ?? null, 'link' => $click['OriginalLink'] ?? null, 'click_location' => $click['ClickLocation'] ?? null, 'tag' => $click['Tag'] ?? null, 'client' => data_get($click, 'Client.Name'), 'country' => data_get($click, 'Geo.Country')], $clicks), 'count' => count($clicks)];
    }

    public function triggerItemId(array $item): string
    {
        return ($item['message_id'] ?? '').':'.($item['clicked_at'] ?? '').':'.($item['link'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 500];
    }
}
