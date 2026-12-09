<?php

namespace Agent1o1\NodeKit\Tests\Fixtures\Chat;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Attributes\Trigger;
use Agent1o1\NodeKit\Tests\Fixtures\Effect;

#[Node('List New Messages', 'Lists new messages.', Effect::Read, type: 'chat_new_messages')]
#[Trigger('New message', 'Starts when a message arrives.', itemsPath: 'messages', pollMinutes: 15, newestFirst: true)]
class ChatListNewMessagesNode extends AbstractChatNode {}
