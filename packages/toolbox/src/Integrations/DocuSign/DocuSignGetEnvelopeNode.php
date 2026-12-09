<?php

namespace Agent1o1\Toolbox\Integrations\DocuSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Envelope', 'Checks where a document sent for signature stands: its status and, for each signer, whether they have signed.', ActionEffect::Read)]
class DocuSignGetEnvelopeNode extends AbstractDocuSignNode
{
    protected function configFields(): array
    {
        return [
            ...$this->accountFields(),
            'envelope_id' => Field::required(Field::text('Envelope ID', 'From a send step or List Envelopes.', 'a1b2c3d4-0000-0000-0000-000000000000')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->envelopeId($config);
        $envelope = $this->shapeEnvelope($this->docuSignClient($run, $config)->get($this->root($run, $config)."/envelopes/{$id}", ['include' => 'recipients']));

        return [...$envelope, 'result' => $envelope['status'], 'is_complete' => $envelope['status'] === 'completed'];
    }

    public function outputSchema(): array
    {
        $schema = parent::outputSchema();
        $schema['properties']['result'] = ['title' => 'Branch', 'description' => 'The status, so an edge can follow completed, declined or voided.'];
        $schema['properties']['is_complete'] = ['title' => 'Is complete', 'description' => 'True once every signer has signed.'];
        $schema['properties']['completed_at'] = ['title' => 'Completed at', 'description' => 'When the last signer signed.'];

        return $schema;
    }
}
