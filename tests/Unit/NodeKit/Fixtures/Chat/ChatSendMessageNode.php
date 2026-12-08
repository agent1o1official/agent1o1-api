<?php

namespace Tests\Unit\NodeKit\Fixtures\Chat;

use Agent1o1\NodeKit\Attributes\Node;
use Tests\Unit\NodeKit\Fixtures\Effect;

#[Node('Send Message', 'Sends a message.', Effect::Write)]
class ChatSendMessageNode extends AbstractChatNode {}
