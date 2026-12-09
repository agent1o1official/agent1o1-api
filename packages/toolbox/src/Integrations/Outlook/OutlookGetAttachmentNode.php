<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Attachment', 'Downloads a file attached to a message as base64. Attached emails and cloud links have no file content.', ActionEffect::Read)]
class OutlookGetAttachmentNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'attachment_id' => Field::required(Field::text('Attachment id', 'From List Attachments.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $file = $this->get($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/attachments/'.$this->pathId($config, 'attachment_id', 'The attachment'), $config);

        return ['id' => $file['id'] ?? null, 'name' => $file['name'] ?? null, 'content_type' => $file['contentType'] ?? null, 'size' => $file['size'] ?? null, 'content_base64' => $file['contentBytes'] ?? null];
    }
}
