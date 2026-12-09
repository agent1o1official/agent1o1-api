<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Reactivate Bounced Address', 'Lets Postmark send to an address again after a bounce deactivated it.', ActionEffect::Write)]
class PostmarkActivateBounceNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'bounce_id' => Field::required(Field::text('Bounce id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = (array) $this->postmark($run, $config, 'PUT', '/bounces/'.$this->pathPart($config, 'bounce_id', 'The bounce id').'/activate', []);

        return ['activated' => true, ...$this->shapeBounce((array) ($result['Bounce'] ?? []))];
    }
}
