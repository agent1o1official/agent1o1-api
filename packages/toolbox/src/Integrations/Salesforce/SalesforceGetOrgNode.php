<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Org', 'Reads the connected org\'s API usage limits and checks the connection works.', ActionEffect::Read)]
class SalesforceGetOrgNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $limits = $this->salesforce($run, $config, 'GET', '/limits');
        $login = app(CrmAccessTokens::class)->salesforce($this->resolveCredentialData($run, $config));

        return ['instance' => $login['instance'], 'api_requests_max' => data_get($limits, 'DailyApiRequests.Max'), 'api_requests_left' => data_get($limits, 'DailyApiRequests.Remaining')];
    }
}
