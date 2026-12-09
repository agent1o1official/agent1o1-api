<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Subscriptions', 'Lists the channels the connected account is subscribed to.', ActionEffect::Read)]
class YouTubeListSubscriptionsNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'max_results' => Field::integer('Max results', null, 25, 1, 50),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->youTubeClient($run, $config)->get('/subscriptions', [
            'part' => 'snippet',
            'mine' => 'true',
            'order' => 'alphabetical',
            'maxResults' => $config['max_results'] ?? 25,
        ]);

        return ['subscriptions' => array_map(fn (array $item): array => $this->subscription($item), (array) ($response['items'] ?? []))];
    }
}
