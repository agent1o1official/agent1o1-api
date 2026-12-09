<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Draft', 'Deletes a draft. This can\'t be undone.', ActionEffect::Destructive)]
class GmailDeleteDraftNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'draft_id' => Field::required(Field::text('Draft id', 'From List Drafts or Create Draft.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->delete($run, '/users/me/drafts/'.$this->pathId($config, 'draft_id', 'The draft'), $config);

        return ['deleted' => true, 'draft_id' => trim((string) $config['draft_id'])];
    }
}
