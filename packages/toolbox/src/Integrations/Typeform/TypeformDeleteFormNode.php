<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Form', 'Deletes a form and all its responses. This can\'t be undone.', ActionEffect::Destructive)]
class TypeformDeleteFormNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->formId($config);

        $this->typeform($run, $config, 'DELETE', "/forms/{$id}");

        return ['deleted' => true, 'form_id' => $id];
    }
}
