<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Link Records', 'Links two records, e.g. a contact to a company, or a deal to a contact (HubSpot\'s default link).', ActionEffect::Write)]
class HubSpotAssociateNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'from_object' => Field::required(Field::select('From', ['contacts' => 'Contact', 'companies' => 'Company', 'deals' => 'Deal', 'tickets' => 'Ticket'], null, 'contacts')),
            'from_id' => Field::required(Field::text('From id', 'A number.')),
            'to_object' => Field::required(Field::select('To', ['contacts' => 'Contact', 'companies' => 'Company', 'deals' => 'Deal', 'tickets' => 'Ticket'], null, 'companies')),
            'to_id' => Field::required(Field::text('To id', 'A number.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $from = $this->objectOf($config, 'from_object');
        $to = $this->objectOf($config, 'to_object');
        $fromId = $this->numericId($config, 'from_id', 'The first record');
        $toId = $this->numericId($config, 'to_id', 'The second record');

        $this->hubspot($run, $config, 'PUT', "/crm/v4/objects/{$from}/{$fromId}/associations/default/{$to}/{$toId}");

        return ['linked' => true, 'from' => "{$from}/{$fromId}", 'to' => "{$to}/{$toId}"];
    }
}
