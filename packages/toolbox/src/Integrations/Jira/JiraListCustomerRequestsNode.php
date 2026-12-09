<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Customer Requests', 'Lists Service Management requests, optionally of one service desk or status.', ActionEffect::Read)]
class JiraListCustomerRequestsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'service_desk' => Field::dynamic('Service desk', 'jira.service_desks', 'Pick a service desk, or give its id.', '1'),
            'status' => Field::select('Status', ['OPEN_REQUESTS' => 'Open', 'CLOSED_REQUESTS' => 'Closed', 'ALL_REQUESTS' => 'All'], default: 'ALL_REQUESTS'),
            'query' => Field::text('Search', 'Only requests with this text.'),
            'limit' => Field::integer('Max results', null, 25, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $requests = $this->listDeskPages($run, $config, '/request', [
            'serviceDeskId' => filled($config['service_desk'] ?? null) ? (string) $config['service_desk'] : null,
            'requestStatus' => (string) ($config['status'] ?? 'ALL_REQUESTS'),
            'searchTerm' => $config['query'] ?? null,
        ], $this->limit($config, 25, 200));

        return ['requests' => array_map($this->shapeRequest(...), $requests), 'count' => count($requests)];
    }
}
