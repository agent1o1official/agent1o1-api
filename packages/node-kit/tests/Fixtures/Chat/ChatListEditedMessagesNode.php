<?php

namespace Agent1o1\NodeKit\Tests\Fixtures\Chat;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Attributes\Trigger;

#[Node('List Edited Messages', 'Lists edited messages.')]
#[Trigger('Message edited', 'Starts when a message is edited.')]
class ChatListEditedMessagesNode extends ChatListNewMessagesNode {}
