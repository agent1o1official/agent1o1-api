<?php

namespace Agent1o1\NodeKit\Tests\Fixtures;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Concerns\ReadsNodeAttributes;

#[Node('Ask AI', 'Asks a model.', category: 'ai')]
class AskAiNode
{
    use ReadsNodeAttributes;
}
