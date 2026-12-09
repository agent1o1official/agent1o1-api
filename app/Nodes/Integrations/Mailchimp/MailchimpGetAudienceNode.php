<?php

namespace App\Nodes\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Audience', 'Gets one audience: its counts, rates and sender defaults.', ActionEffect::Read)]
class MailchimpGetAudienceNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeList((array) $this->mailchimp($run, $config, 'GET', '/lists/'.$this->listId($config)));
    }
}
