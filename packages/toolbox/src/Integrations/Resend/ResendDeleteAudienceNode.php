<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Audience', 'Deletes an audience and the contacts in it. This can\'t be undone.', ActionEffect::Destructive)]
class ResendDeleteAudienceNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->pathPart($config, 'audience_id', 'The audience');

        $this->resend($run, $config, 'DELETE', "/audiences/{$id}");

        return ['deleted' => true, 'audience_id' => trim((string) $config['audience_id'])];
    }
}
