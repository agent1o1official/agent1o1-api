<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Attachment', 'Downloads one attachment of an email as base64. Get Message lists the attachment IDs.', ActionEffect::Read)]
class GmailGetAttachmentNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'gmail.messages', 'Pick a recent email, or map a message ID from an earlier step.', '18c2f0a1b2c3d4e5')),
            'attachment_id' => Field::required(Field::text('Attachment ID', 'The "attachmentId" of a part in Get Message\'s payload.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $attachment = $this->get(
            $run,
            '/users/me/messages/'.rawurlencode((string) $config['message_id']).'/attachments/'.rawurlencode((string) $config['attachment_id']),
            $config,
        );

        return [
            'size' => (int) ($attachment['size'] ?? 0),
            // Gmail sends base64url; hand on ordinary base64, which every consumer reads.
            'content_base64' => strtr((string) ($attachment['data'] ?? ''), '-_', '+/'),
        ];
    }
}
