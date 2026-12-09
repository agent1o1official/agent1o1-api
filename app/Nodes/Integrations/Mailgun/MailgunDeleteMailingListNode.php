<?php

namespace App\Nodes\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Mailing List', 'Deletes a mailing list and its members. This can\'t be undone.', ActionEffect::Destructive)]
class MailgunDeleteMailingListNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'list' => Field::required($this->listField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $this->mailgun($run, $config, 'DELETE', '/v3/lists/'.$this->listAddress($config));

        return ['deleted' => true, 'list' => strtolower(trim((string) $config['list']))];
    }
}
