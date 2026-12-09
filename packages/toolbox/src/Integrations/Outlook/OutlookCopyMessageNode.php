<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Copy Message to Folder', 'Puts a copy of a message in another folder. The original stays where it is.', ActionEffect::Write)]
class OutlookCopyMessageNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'folder' => Field::required(Field::dynamic('Copy to folder', 'outlook.folders', 'A folder, or a well-known name: inbox, archive, junkemail, deleteditems.', 'archive')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $copy = $this->post($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/copy', $config, ['destinationId' => $this->requiredText($config, 'folder', 'The folder')]);

        return ['copied' => true, 'message_id' => $copy['id'] ?? null, 'original_id' => trim((string) $config['message_id']), 'folder_id' => $copy['parentFolderId'] ?? null];
    }
}
