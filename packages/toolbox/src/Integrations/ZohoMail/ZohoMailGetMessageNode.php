<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Message', 'Reads the content of a message. Says whether it exists.', ActionEffect::Read)]
class ZohoMailGetMessageNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [
            'folder_id' => Field::required($this->folderField()),
            'message_id' => Field::required(Field::text('Message id', 'From a previous step (a long number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $folder = $this->numericId($config, 'folder_id', 'The folder');
        $id = $this->numericId($config, 'message_id', 'The message');
        $account = $this->accountId($run, $config);
        $response = $this->mailRaw($run, $config, 'GET', "accounts/{$account}/folders/{$folder}/messages/{$id}/content");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return ['found' => true, 'id' => $id, 'folder_id' => $folder, 'content' => $response->json('data.content')];
    }
}
