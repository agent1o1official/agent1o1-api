<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Bounce', 'Reads one bounce.', ActionEffect::Read)]
class PostmarkGetBounceNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'bounce_id' => Field::required(Field::text('Bounce id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeBounce((array) $this->postmark($run, $config, 'GET', '/bounces/'.$this->pathPart($config, 'bounce_id', 'The bounce id')));
    }
}
