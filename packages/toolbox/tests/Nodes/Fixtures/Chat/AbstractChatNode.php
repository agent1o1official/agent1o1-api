<?php

namespace Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeAttributes;

#[Integration(key: 'chat_app', name: 'Chat', typePrefix: 'chat')]
abstract class AbstractChatNode
{
    use ReadsNodeAttributes;
}
