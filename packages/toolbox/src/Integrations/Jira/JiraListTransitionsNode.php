<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Transitions', 'Lists the statuses an issue can move to right now, and the transition for each.', ActionEffect::Read)]
class JiraListTransitionsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $answer = $this->request($run, $config, 'GET', '/issue/'.rawurlencode($this->issueKey($config)).'/transitions');

        $transitions = array_values(array_map(fn (array $transition): array => [
            'id' => $transition['id'] ?? null,
            'name' => $transition['name'] ?? null,
            'to_status' => data_get($transition, 'to.name'),
            'to_status_category' => data_get($transition, 'to.statusCategory.name'),
            'has_screen' => $transition['hasScreen'] ?? null,
        ], array_filter((array) ($answer['transitions'] ?? []), 'is_array')));

        return ['transitions' => $transitions, 'count' => count($transitions)];
    }
}
