<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Customer Request', 'Gets one Service Management request by its issue key, with its status and customer portal link.', ActionEffect::Read)]
class JiraGetCustomerRequestNode extends AbstractJiraNode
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
        $request = $this->request($run, $config, 'GET', '/request/'.rawurlencode($this->issueKey($config)), [], null, 'servicedesk');

        return [
            ...$this->shapeRequest($request),
            'summary' => collect((array) ($request['requestFieldValues'] ?? []))->firstWhere('fieldId', 'summary')['value'] ?? null,
        ];
    }
}
