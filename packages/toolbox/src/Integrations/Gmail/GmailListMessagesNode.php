<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Integrations\Gmail\Concerns\ShapesGmailMessages;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Messages', 'Lists messages in the inbox matching a query.', ActionEffect::Read)]
#[Trigger('Gmail: New email', 'Starts the flow when a new email matching the search arrives.', itemsPath: 'messages', pollMinutes: 1, newestFirst: true)]
class GmailListMessagesNode extends AbstractGmailNode implements SupportsTriggerMode
{
    use ActsAsTrigger;
    use ShapesGmailMessages;

    protected function configFields(): array
    {
        return [
            'query' => Field::text('Search', 'Gmail search syntax, same as the Gmail search box.', 'from:boss@example.com is:unread newer_than:1d'),
            'label_ids' => Field::dynamic('Only in labels', 'gmail.labels', 'Only messages with all of these labels. Leave empty for the whole mailbox.', multiple: true, type: 'array'),
            'include_spam_trash' => Field::advanced(Field::boolean('Include spam and trash')),
            'max_results' => Field::integer('Max results', null, 10, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = http_build_query(array_filter([
            'q' => $config['query'] ?? '',
            'maxResults' => $config['max_results'] ?? 10,
            'includeSpamTrash' => ($config['include_spam_trash'] ?? false) ? 'true' : null,
        ], fn (mixed $value): bool => $value !== null && $value !== ''));

        // The label parameter repeats (`labelIds=A&labelIds=B`): Gmail ignores PHP's `labelIds[0]=A`.
        foreach (array_values(array_filter((array) ($config['label_ids'] ?? []))) as $label) {
            $query .= '&labelIds='.rawurlencode((string) $label);
        }

        return $this->get($run, '/users/me/messages?'.ltrim($query, '&'), $config);
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => max((int) ($config['max_results'] ?? 0), 100)];
    }

    /**
     * The list call returns only ids: fetch each new message so the run has
     * its headers, body text and attachments to work with.
     */
    public function expandTriggerItem(RunContext $run, array $config, array $item): array
    {
        return $this->flatMessage($this->get($run, '/users/me/messages/'.rawurlencode((string) $item['id']).'?format=full', $config));
    }
}
