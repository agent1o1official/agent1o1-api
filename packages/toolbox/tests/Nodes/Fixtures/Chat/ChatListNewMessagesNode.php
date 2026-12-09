<?php

namespace Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Effect;

#[Node('List New Messages', 'Lists new messages.', Effect::Read, type: 'chat_new_messages')]
#[Trigger('New message', 'Starts when a message arrives.', itemsPath: 'messages', pollMinutes: 15, newestFirst: true)]
class ChatListNewMessagesNode extends AbstractChatNode {}
