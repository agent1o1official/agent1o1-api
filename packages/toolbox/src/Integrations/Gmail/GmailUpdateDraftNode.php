<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Integrations\Gmail\Concerns\BuildsMimeMessage;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Draft', 'Replaces a draft\'s recipients, subject and body.', ActionEffect::Write)]
class GmailUpdateDraftNode extends AbstractGmailNode
{
    use BuildsMimeMessage;

    protected function configFields(): array
    {
        return [
            'draft_id' => Field::required(Field::text('Draft id', 'From List Drafts or Create Draft.')),
            'to' => Field::required(Field::emails('To')),
            'cc' => Field::emails('Cc'),
            'bcc' => Field::emails('Bcc'),
            'subject' => Field::required(Field::text('Subject')),
            'body' => Field::required(Field::textarea('Body')),
            'is_html' => Field::boolean('Write as HTML', 'Treat the body as HTML instead of plain text.'),
            'attachments' => Field::json('Attachments', 'A list of files: {"filename": "report.csv", "content": "a,b", "mime_type": "text/csv"}. Use "content_base64" for binary files.', 'array'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $raw = $this->rawMessage([
            'To' => $this->addressList($config['to']),
            'Cc' => $this->addressList($config['cc'] ?? ''),
            'Bcc' => $this->addressList($config['bcc'] ?? ''),
            'Subject' => (string) $config['subject'],
        ], (string) $config['body'], (bool) ($config['is_html'] ?? false), (array) ($config['attachments'] ?? []));

        $draft = $this->put($run, '/users/me/drafts/'.$this->pathId($config, 'draft_id', 'The draft'), $config, ['message' => ['raw' => $raw]]);

        return ['updated' => true, 'draft_id' => $draft['id'] ?? $config['draft_id'], 'message_id' => $draft['message']['id'] ?? null];
    }
}
