<?php

namespace App\Nodes\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Send Draft', 'Sends a draft made earlier, for example by Create Draft.', ActionEffect::External)]
class GmailSendDraftNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'draft_id' => Field::required(Field::text('Draft ID', 'The "id" that Create Draft returned.', 'r-1234567890')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->post($run, '/users/me/drafts/send', $config, ['id' => (string) $config['draft_id']]);
    }
}
