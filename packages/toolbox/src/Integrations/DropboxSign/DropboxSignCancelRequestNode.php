<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Cancel Request', 'Cancels a document that has been sent but not fully signed. A completed request cannot be cancelled.', ActionEffect::Destructive)]
class DropboxSignCancelRequestNode extends AbstractDropboxSignNode
{
    protected function configFields(): array
    {
        return [
            'signature_request_id' => Field::required(Field::text('Request ID', null, 'fa5c8a0b0f492d768749333ad6fcc214c111e967')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requestId($config);
        $this->dropboxSignClient($run, $config)->post("/signature_request/cancel/{$id}", []);

        return ['signature_request_id' => $id, 'cancelled' => true];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'signature_request_id' => ['title' => 'Request ID', 'description' => 'The request cancelled.'],
                'cancelled' => ['title' => 'Cancelled', 'description' => 'True when it was cancelled.'],
            ],
        ];
    }
}
