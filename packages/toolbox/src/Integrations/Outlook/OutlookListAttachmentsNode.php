<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Attachments', 'Lists the files attached to a message.', ActionEffect::Read)]
class OutlookListAttachmentsNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->get($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/attachments', $config, ['$select' => 'id,name,contentType,size,isInline']);
        $attachments = array_map(fn (array $file): array => ['id' => $file['id'] ?? null, 'name' => $file['name'] ?? null, 'content_type' => $file['contentType'] ?? null, 'size' => $file['size'] ?? null, 'inline' => (bool) ($file['isInline'] ?? false)], array_values(array_filter((array) ($found['value'] ?? []), 'is_array')));

        return ['attachments' => $attachments, 'count' => count($attachments)];
    }
}
