<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Email Campaigns', 'Lists email campaigns, newest first, optionally by status, with their statistics. As a trigger it starts the flow for each campaign that gets sent.', ActionEffect::Read)]
#[Trigger('Brevo: Campaign sent', 'Starts the flow when a Brevo email campaign has been sent.', itemsPath: 'campaigns', newestFirst: true)]
class BrevoListCampaignsNode extends AbstractBrevoNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['sent' => 'Sent', 'any' => 'Any', 'draft' => 'Draft', 'queued' => 'Scheduled', 'inProcess' => 'Sending', 'suspended' => 'Suspended', 'archive' => 'Archived'], null, 'sent'),
            'limit' => Field::integer('Max results', null, 20, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = (string) ($config['status'] ?? 'sent');
        $campaigns = $this->listAll($run, $config, '/emailCampaigns', 'campaigns', [
            'status' => $status !== 'any' && $status !== '' ? $status : null,
            'sort' => 'desc',
            'statistics' => 'globalStats',
        ], $this->limit($config, 20), 100);

        return ['campaigns' => array_map($this->shapeCampaign(...), $campaigns), 'count' => count($campaigns)];
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'status' => 'sent', 'limit' => 50];
    }
}
