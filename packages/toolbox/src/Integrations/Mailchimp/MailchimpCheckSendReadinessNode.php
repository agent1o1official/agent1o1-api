<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Check Campaign Is Ready', 'Runs Mailchimp\'s send checklist on a draft: is it ready to send, and if not, what is missing.', ActionEffect::Read)]
class MailchimpCheckSendReadinessNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->campaignId($config);
        $checklist = (array) $this->mailchimp($run, $config, 'GET', "/campaigns/{$id}/send-checklist");
        $problems = array_values(array_map(fn (array $item): string => trim(($item['heading'] ?? '').': '.($item['details'] ?? ''), ': '), array_filter((array) ($checklist['items'] ?? []), fn (mixed $item): bool => is_array($item) && ($item['type'] ?? null) === 'error')));

        return ['campaign_id' => $id, 'ready' => (bool) ($checklist['is_ready'] ?? false), 'problems' => $problems];
    }
}
