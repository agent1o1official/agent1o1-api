<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Integrations\Gmail\Concerns\BuildsMimeMessage;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Draft', 'Creates a draft email message.', ActionEffect::Write)]
class GmailCreateDraftNode extends AbstractGmailNode
{
    use BuildsMimeMessage;

    protected function configFields(): array
    {
        return [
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

        return $this->post($run, '/users/me/drafts', $config, ['message' => ['raw' => $raw]]);
    }
}
