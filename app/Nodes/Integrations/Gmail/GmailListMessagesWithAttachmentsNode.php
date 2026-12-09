<?php

namespace App\Nodes\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use App\Models\Runs\Run;

/**
 * Messages that carry a file. The same search as List Messages with
 * `has:attachment` added, so a flow can start on invoices, reports and
 * receipts and nothing else.
 */
#[Node('List Messages With Attachments', 'Lists messages that have a file attached, matching a query.')]
#[Trigger('Gmail: New email with attachment', 'Starts the flow when an email with a file attached arrives, with the files listed.')]
class GmailListMessagesWithAttachmentsNode extends GmailListMessagesNode
{
    public function execute(Run $run, array $config, array $context): array
    {
        return parent::execute($run, [...$config, 'query' => trim('has:attachment '.($config['query'] ?? ''))], $context);
    }
}
