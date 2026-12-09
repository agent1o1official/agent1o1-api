<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Subscriber to Sequence', 'Starts a subscriber on an email sequence.', ActionEffect::External)]
class KitAddSubscriberToSequenceNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'sequence_id' => Field::required(Field::dynamic('Sequence', 'kit.sequences', 'Pick a sequence.', 'Welcome series', type: 'integer')),
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sequence = $this->numericId($config, 'sequence_id', 'The sequence');
        $value = trim((string) ($config['subscriber'] ?? ''));

        if (ctype_digit($value)) {
            $this->kit($run, $config, 'POST', "/sequences/{$sequence}/subscribers/{$value}");
        } else {
            $this->kit($run, $config, 'POST', "/sequences/{$sequence}/subscribers", ['email_address' => $this->email($config, 'subscriber')]);
        }

        return ['added' => true, 'sequence_id' => $sequence, 'subscriber' => $value];
    }
}
