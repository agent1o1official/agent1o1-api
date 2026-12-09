<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Drafts', 'Lists drafts, optionally only those matching a Gmail search.', ActionEffect::Read)]
class GmailListDraftsNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::text('Search', 'Gmail search, e.g. subject:invoice.'),
            'limit' => Field::integer('Max results', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->get($run, '/users/me/drafts', $config, array_filter(['maxResults' => max(1, min(100, (int) ($config['limit'] ?? 25))), 'q' => filled($config['query'] ?? null) ? trim((string) $config['query']) : null], fn (mixed $value): bool => $value !== null));
        $drafts = array_map(fn (array $draft): array => ['draft_id' => $draft['id'] ?? null, 'message_id' => $draft['message']['id'] ?? null, 'thread_id' => $draft['message']['threadId'] ?? null], array_values(array_filter((array) ($found['drafts'] ?? []), 'is_array')));

        return ['drafts' => $drafts, 'count' => count($drafts)];
    }
}
