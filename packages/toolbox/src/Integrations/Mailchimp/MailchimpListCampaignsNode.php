<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Campaigns', 'Lists campaigns, newest first, optionally by status or audience. As a trigger it starts the flow for each campaign that gets sent.', ActionEffect::Read)]
#[Trigger('Mailchimp: Campaign sent', 'Starts the flow when a Mailchimp campaign has been sent.', itemsPath: 'campaigns', newestFirst: true)]
class MailchimpListCampaignsNode extends AbstractMailchimpNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['sent' => 'Sent', 'any' => 'Any', 'save' => 'Draft', 'paused' => 'Paused', 'schedule' => 'Scheduled', 'sending' => 'Sending'], null, 'sent'),
            'list_id' => Field::advanced($this->audienceField('Only campaigns to this audience.')),
            'limit' => Field::integer('Max results', null, 20, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = (string) ($config['status'] ?? 'sent');
        $sent = $status === 'sent';
        $campaigns = $this->listAll($run, $config, '/campaigns', 'campaigns', [
            'status' => $status !== 'any' && $status !== '' ? $status : null,
            'list_id' => filled($config['list_id'] ?? null) ? $this->listId($config) : null,
            'sort_field' => $sent ? 'send_time' : 'create_time',
            'sort_dir' => 'DESC',
        ], $this->limit($config, 20));

        return ['campaigns' => array_map($this->shapeCampaign(...), $campaigns), 'count' => count($campaigns)];
    }

    /**
     * Only campaigns that went out.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'status' => 'sent', 'limit' => 50];
    }
}
