<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Task Lists', 'Lists the account\'s task lists.', ActionEffect::Read)]
class GoogleTasksListTaskListsNode extends AbstractGoogleTasksNode
{
    protected function configFields(): array
    {
        return [
            'max_results' => Field::integer('Max results', null, 100, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleTasksClient($run, $config)->get('/users/@me/lists', ['maxResults' => $config['max_results'] ?? 100]);

        return ['task_lists' => array_map(fn (array $list): array => [
            'id' => $list['id'] ?? null,
            'title' => $list['title'] ?? null,
            'updated' => $list['updated'] ?? null,
        ], (array) ($response['items'] ?? []))];
    }
}
