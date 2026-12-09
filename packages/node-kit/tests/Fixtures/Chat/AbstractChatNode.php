<?php

namespace Agent1o1\NodeKit\Tests\Fixtures\Chat;

use Agent1o1\NodeKit\Attributes\Integration;
use Agent1o1\NodeKit\Concerns\ReadsNodeAttributes;

#[Integration(key: 'chat_app', name: 'Chat', typePrefix: 'chat')]
abstract class AbstractChatNode
{
    use ReadsNodeAttributes;
}
