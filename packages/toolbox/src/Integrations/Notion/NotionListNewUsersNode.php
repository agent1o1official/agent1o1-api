<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List New Users', 'Lists the people in the workspace, newest last.', ActionEffect::Read)]
#[Trigger('Notion: New workspace member', 'Starts the flow when someone joins the Notion workspace.', itemsPath: 'users', pollMinutes: 15)]
class NotionListNewUsersNode extends AbstractNotionNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = array_values(array_filter(
            array_map($this->shapeUser(...), $this->list($run, 'get', '/users', $config, [], 500)),
            fn (array $user): bool => $user['type'] === 'person',
        ));

        return ['users' => $users];
    }

    /**
     * The last people of the list: new members are added at its end.
     */
    public function triggerItems(array $output, array $config): array
    {
        $users = array_values(array_filter((array) ($output['users'] ?? []), 'is_array'));

        return array_slice($users, -max(1, (int) config('triggers.poll_max_items')));
    }
}
