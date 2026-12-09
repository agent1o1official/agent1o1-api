<?php

namespace Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;

#[Node('List Edited Messages', 'Lists edited messages.')]
#[Trigger('Message edited', 'Starts when a message is edited.')]
class ChatListEditedMessagesNode extends ChatListNewMessagesNode {}
