<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Conversation', 'Lists the messages of a ticket (customer mails, agent replies, forwards), oldest first.', ActionEffect::Read)]
class ZohoDeskListThreadsNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'ticket_id' => Field::required(Field::text('Ticket id', 'An id from a previous step (a long number).')),
            'limit' => Field::integer('Max results', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $threads = $this->listAll($run, $config, '/tickets/'.$this->numericId($config, 'ticket_id', 'The ticket').'/threads', [], $this->limit($config, 50, 200));

        return ['threads' => array_map(fn (array $thread): array => ['id' => isset($thread['id']) ? (string) $thread['id'] : null, 'direction' => $thread['direction'] ?? null, 'channel' => $thread['channel'] ?? null, 'summary' => $thread['summary'] ?? null, 'from' => data_get($thread, 'author.email') ?? ($thread['fromEmailAddress'] ?? null), 'author' => data_get($thread, 'author.name'), 'created_at' => $thread['createdTime'] ?? null], $threads), 'count' => count($threads)];
    }
}
