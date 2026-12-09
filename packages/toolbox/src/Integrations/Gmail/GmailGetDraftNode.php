<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Integrations\Gmail\Concerns\ShapesGmailMessages;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Draft', 'Reads a draft: recipients, subject and text.', ActionEffect::Read)]
class GmailGetDraftNode extends AbstractGmailNode
{
    use ShapesGmailMessages;

    protected function configFields(): array
    {
        return [
            'draft_id' => Field::required(Field::text('Draft id', 'From List Drafts or Create Draft.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $draft = $this->get($run, '/users/me/drafts/'.$this->pathId($config, 'draft_id', 'The draft').'?format=full', $config);

        return ['draft_id' => $draft['id'] ?? $config['draft_id'], ...$this->flatMessage((array) ($draft['message'] ?? []))];
    }
}
