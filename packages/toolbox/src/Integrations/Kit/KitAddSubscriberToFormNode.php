<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Subscriber to Form', 'Signs a subscriber up through a form, as if they had submitted it (so its welcome flow runs).', ActionEffect::External)]
class KitAddSubscriberToFormNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required(Field::dynamic('Form', 'kit.forms', 'Pick a form.', 'Newsletter signup', type: 'integer')),
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->numericId($config, 'form_id', 'The form');
        $value = trim((string) ($config['subscriber'] ?? ''));

        if (ctype_digit($value)) {
            $this->kit($run, $config, 'POST', "/forms/{$form}/subscribers/{$value}");
        } else {
            $this->kit($run, $config, 'POST', "/forms/{$form}/subscribers", ['email_address' => $this->email($config, 'subscriber')]);
        }

        return ['added' => true, 'form_id' => $form, 'subscriber' => $value];
    }
}
