<?php

namespace App\Nodes\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Audience', 'Deletes an audience and all its members. This can\'t be undone.', ActionEffect::Destructive)]
class MailchimpDeleteAudienceNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->listId($config);

        $this->mailchimp($run, $config, 'DELETE', "/lists/{$id}");

        return ['deleted' => true, 'list_id' => $id];
    }
}
