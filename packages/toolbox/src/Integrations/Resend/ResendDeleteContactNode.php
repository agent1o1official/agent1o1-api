<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Contact', 'Removes a contact from an audience. This can\'t be undone.', ActionEffect::Destructive)]
class ResendDeleteContactNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
            'contact' => Field::required(Field::text('Contact', 'Their email address or Resend id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->resend($run, $config, 'DELETE', '/audiences/'.$this->pathPart($config, 'audience_id', 'The audience').'/contacts/'.$this->pathPart($config, 'contact', 'The contact'));

        return ['deleted' => true, 'contact' => trim((string) $config['contact'])];
    }
}
