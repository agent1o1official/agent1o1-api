<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Current User', 'Gets the person the Linear account belongs to, and their organization.', ActionEffect::Read)]
class LinearGetMeNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $viewer = (array) ($this->graphql($run, $config, 'query { viewer { id name displayName email active admin url organization { id name urlKey } } }')['viewer'] ?? []);

        return [...$this->shapeUser($viewer), 'organization' => data_get($viewer, 'organization.name'), 'organization_id' => data_get($viewer, 'organization.id'), 'organization_key' => data_get($viewer, 'organization.urlKey')];
    }
}
