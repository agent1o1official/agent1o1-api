<?php

namespace Agent1o1\NodeKit\Tests\Fixtures\Chat;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Tests\Fixtures\Effect;

#[Node('Send Message', 'Sends a message.', Effect::Write)]
class ChatSendMessageNode extends AbstractChatNode {}
