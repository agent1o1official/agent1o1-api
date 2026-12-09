<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Signature Request', 'Checks where a document sent for signature stands: its status and whether each signer has signed.', ActionEffect::Read)]
class DropboxSignGetRequestNode extends AbstractDropboxSignNode
{
    protected function configFields(): array
    {
        return [
            'signature_request_id' => Field::required(Field::text('Request ID', 'From a send step or List Signature Requests.', 'fa5c8a0b0f492d768749333ad6fcc214c111e967')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requestId($config);
        $request = $this->shapeRequest((array) ($this->dropboxSignClient($run, $config)->get("/signature_request/{$id}")['signature_request'] ?? []));

        return [...$request, 'result' => $request['status']];
    }

    public function outputSchema(): array
    {
        $schema = parent::outputSchema();
        $schema['properties']['result'] = ['title' => 'Branch', 'description' => 'The status, so an edge can follow complete, declined or awaiting_signature.'];

        return $schema;
    }
}
