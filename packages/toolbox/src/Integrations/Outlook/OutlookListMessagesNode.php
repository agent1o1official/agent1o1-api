<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Messages', 'Lists messages in a mail folder (the inbox by default), newest first.', ActionEffect::Read)]
#[Trigger('Outlook: New email', 'Starts the flow when a new email arrives in the folder.', itemsPath: 'value', pollMinutes: 1, newestFirst: true)]
class OutlookListMessagesNode extends AbstractOutlookNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'folder' => Field::dynamic('Folder', 'outlook.folders', 'A folder, or a well-known name: inbox, archive, junkemail, deleteditems.', 'inbox'),
            'search' => Field::text('Search', 'Free-text search across subject, body and sender.', 'invoice'),
            'received_after' => Field::datetime('Received after', 'Ignored when Search is set.'),
            'max_results' => Field::integer('Max results', null, 10, 1, 50),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = [
            '$top' => min((int) ($config['max_results'] ?? 10), 50),
            '$select' => 'id,conversationId,subject,from,toRecipients,ccRecipients,receivedDateTime,bodyPreview,webLink,isRead,categories',
        ];

        // Graph doesn't allow $search together with $filter or $orderby.
        if (filled($config['search'] ?? null)) {
            $query['$search'] = '"'.str_replace('"', '', (string) $config['search']).'"';
        } else {
            $query['$orderby'] = 'receivedDateTime desc';

            if (filled($config['received_after'] ?? null)) {
                $query['$filter'] = 'receivedDateTime ge '.now()->parse((string) $config['received_after'])->utc()->format('Y-m-d\\TH:i:s\\Z');
            }
        }

        $folder = rawurlencode((string) ($config['folder'] ?? 'inbox'));

        return $this->get($run, "/me/mailFolders/{$folder}/messages", $config, $query);
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 50];
    }
}
