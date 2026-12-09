<?php

namespace Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Effect;

#[Node('Send Message', 'Sends a message.', Effect::Write)]
class ChatSendMessageNode extends AbstractChatNode {}
