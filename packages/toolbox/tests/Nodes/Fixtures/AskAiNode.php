<?php

namespace Agent1o1\Toolbox\Tests\Nodes\Fixtures;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeAttributes;

#[Node('Ask AI', 'Asks a model.', category: 'ai')]
class AskAiNode
{
    use ReadsNodeAttributes;
}
