<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Webhook', 'Removes a webhook from a form by its tag.', ActionEffect::Destructive)]
class TypeformDeleteWebhookNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'tag' => Field::required(Field::text('Tag', 'The webhook\'s tag.', 'crm-sync')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->formId($config);
        $tag = $this->requiredString($config, 'tag', 'The tag');

        $this->typeform($run, $config, 'DELETE', "/forms/{$form}/webhooks/".rawurlencode($tag));

        return ['deleted' => true, 'form_id' => $form, 'tag' => $tag];
    }
}
