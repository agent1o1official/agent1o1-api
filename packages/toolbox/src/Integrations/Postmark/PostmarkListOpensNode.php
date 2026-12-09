<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Opens', 'Lists email opens, newest first, with the reader\'s client and place. As a trigger it starts the flow for each open.', ActionEffect::Read)]
#[Trigger('Postmark: Email opened', 'Starts the flow when someone opens an email you sent (needs open tracking on). Instant, with a check every few minutes.', itemsPath: 'opens', newestFirst: true)]
class PostmarkListOpensNode extends AbstractPostmarkNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'recipient' => Field::advanced(Field::text('To address')),
            'tag' => Field::advanced(Field::text('Tag')),
            'first_only' => Field::advanced(Field::boolean('First open only', 'Skip repeat opens of the same email.', false)),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $opens = $this->listAll($run, $config, '/messages/outbound/opens', 'Opens', [
            'recipient' => filled($config['recipient'] ?? null) ? trim((string) $config['recipient']) : null,
            'tag' => filled($config['tag'] ?? null) ? trim((string) $config['tag']) : null,
        ], $this->limit($config, 50));

        if ($config['first_only'] ?? false) {
            $opens = array_values(array_filter($opens, fn (array $open): bool => (bool) ($open['FirstOpen'] ?? false)));
        }

        return ['opens' => array_map(fn (array $open): array => ['message_id' => $open['MessageID'] ?? null, 'recipient' => $open['Recipient'] ?? null, 'opened_at' => $open['ReceivedAt'] ?? null, 'first_open' => (bool) ($open['FirstOpen'] ?? false), 'tag' => $open['Tag'] ?? null, 'client' => data_get($open, 'Client.Name'), 'os' => data_get($open, 'OS.Name'), 'platform' => $open['Platform'] ?? null, 'country' => data_get($open, 'Geo.Country')], $opens), 'count' => count($opens)];
    }

    public function triggerItemId(array $item): string
    {
        return ($item['message_id'] ?? '').':'.($item['opened_at'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 500];
    }
}
