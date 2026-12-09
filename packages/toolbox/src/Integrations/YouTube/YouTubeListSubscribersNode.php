<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Subscribers', 'Lists the people subscribed to the connected account\'s channel. Only subscribers who made their subscriptions public are listed.', ActionEffect::Read)]
#[Trigger('YouTube: New subscriber', 'Starts the flow when someone subscribes to your channel. Only public subscribers are visible to YouTube\'s API.', itemsPath: 'subscribers', pollMinutes: 15, newestFirst: true)]
class YouTubeListSubscribersNode extends AbstractYouTubeNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'max_results' => Field::integer('Max results', null, 50, 1, 50),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->youTubeClient($run, $config)->get('/subscriptions', [
            'part' => 'snippet,subscriberSnippet',
            'mySubscribers' => 'true',
            'maxResults' => $config['max_results'] ?? 50,
        ]);

        return ['subscribers' => array_map(fn (array $item): array => $this->subscription($item, true), (array) ($response['items'] ?? []))];
    }

    /**
     * A subscriber's channel id is their stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['channel_id'] ?? '');
    }

    /**
     * Read the widest page, so a burst between two polls isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 50];
    }
}
