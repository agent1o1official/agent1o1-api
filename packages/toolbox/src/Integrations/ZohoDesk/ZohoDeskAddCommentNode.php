<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Comment', 'Adds a comment to a ticket: private for the team, or public so the customer sees it.', ActionEffect::External)]
class ZohoDeskAddCommentNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'ticket_id' => Field::required(Field::text('Ticket id', 'An id from a previous step (a long number).')),
            'content' => Field::required(Field::textarea('Comment')),
            'public' => Field::advanced(Field::boolean('Visible to the customer', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'ticket_id', 'The ticket');
        $comment = $this->desk($run, $config, 'POST', "/tickets/{$id}/comments", [], ['content' => $this->requiredString($config, 'content', 'The comment'), 'isPublic' => (bool) ($config['public'] ?? false), 'contentType' => 'plainText']);

        return ['id' => isset($comment['id']) ? (string) $comment['id'] : null, 'ticket_id' => $id, 'public' => (bool) ($comment['isPublic'] ?? false), 'created_at' => $comment['commentedTime'] ?? null];
    }
}
