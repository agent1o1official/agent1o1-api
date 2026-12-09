<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Issue Link', 'Removes a link between two issues.', ActionEffect::Destructive)]
class JiraDeleteIssueLinkNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'link_id' => Field::required(Field::text('Link id', 'The "id" of a link from Get Issue Links.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'link_id', 'The link id');

        $this->request($run, $config, 'DELETE', '/issueLink/'.rawurlencode($id));

        return ['deleted' => true, 'id' => $id];
    }
}
