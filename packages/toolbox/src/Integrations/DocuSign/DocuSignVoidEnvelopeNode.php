<?php

namespace Agent1o1\Toolbox\Integrations\DocuSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Void Envelope', 'Cancels a document that has been sent but not fully signed, telling the signers why.', ActionEffect::Destructive)]
class DocuSignVoidEnvelopeNode extends AbstractDocuSignNode
{
    protected function configFields(): array
    {
        return [
            ...$this->accountFields(),
            'envelope_id' => Field::required(Field::text('Envelope ID', null, 'a1b2c3d4-0000-0000-0000-000000000000')),
            'reason' => Field::required(Field::text('Reason', 'Shown to the signers.', 'The terms changed; a new agreement will follow.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->envelopeId($config);
        $reason = trim((string) ($config['reason'] ?? ''));

        if ($reason === '') {
            throw new InvalidArgumentException('Give a reason; the signers are shown it.');
        }

        $this->docuSignClient($run, $config)->put($this->root($run, $config)."/envelopes/{$id}", ['status' => 'voided', 'voidedReason' => mb_substr($reason, 0, 200)]);

        return ['envelope_id' => $id, 'status' => 'voided', 'voided' => true];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'envelope_id' => ['title' => 'Envelope ID', 'description' => 'The envelope cancelled.'],
                'status' => ['title' => 'Status', 'description' => 'voided.'],
                'voided' => ['title' => 'Voided', 'description' => 'True when it was cancelled.'],
            ],
        ];
    }
}
