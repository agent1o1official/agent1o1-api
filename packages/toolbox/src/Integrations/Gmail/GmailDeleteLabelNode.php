<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Label', 'Deletes a label and takes it off every message. The messages stay. Built-in labels can\'t be deleted.', ActionEffect::Destructive)]
class GmailDeleteLabelNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'label_id' => Field::required(Field::dynamic('Label', 'gmail.labels', null, 'Clients')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->delete($run, '/users/me/labels/'.$this->pathId($config, 'label_id', 'The label'), $config);

        return ['deleted' => true, 'label_id' => trim((string) $config['label_id'])];
    }
}
