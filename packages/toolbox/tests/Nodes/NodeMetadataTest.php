<?php

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;
use Agent1o1\Toolbox\Nodes\Metadata\TypeNamer;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\AskAiNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\AbstractChatNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\ChatListEditedMessagesNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\ChatListNewMessagesNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\ChatSendMessageNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Effect;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\NotANode;

beforeEach(fn () => NodeMetadata::flush());

it('names an integration node from its class, its folder and the type prefix', function () {
    $metadata = NodeMetadata::for(ChatSendMessageNode::class);

    expect($metadata->type)->toBe('chat_send_message')
        ->and($metadata->displayName())->toBe('Chat: Send Message')
        ->and($metadata->description)->toBe('Sends a message.')
        ->and($metadata->category)->toBe('chat_app')
        ->and($metadata->effect)->toBe(Effect::Write)
        ->and($metadata->trigger)->toBeNull();
});

it('keeps an explicit type and reads the trigger attribute', function () {
    $metadata = NodeMetadata::for(ChatListNewMessagesNode::class);

    expect($metadata->type)->toBe('chat_new_messages')
        ->and($metadata->trigger?->name)->toBe('New message')
        ->and($metadata->trigger?->itemsPath)->toBe('messages')
        ->and($metadata->trigger?->pollMinutes)->toBe(15)
        ->and($metadata->trigger?->newestFirst)->toBeTrue();
});

it('names a node outside an integration from its class alone', function () {
    $metadata = NodeMetadata::for(AskAiNode::class);

    expect($metadata->type)->toBe('ask_ai')
        ->and($metadata->displayName())->toBe('Ask AI')
        ->and($metadata->category)->toBe('ai')
        ->and($metadata->integration)->toBeNull();
});

it('answers the node contract methods through the trait', function () {
    $node = new ChatSendMessageNode;

    expect($node->type())->toBe('chat_send_message')
        ->and($node->name())->toBe('Chat: Send Message')
        ->and($node->description())->toBe('Sends a message.')
        ->and($node->category())->toBe('chat_app');
});

it('survives a round trip through the cache array', function () {
    $original = NodeMetadata::for(ChatListNewMessagesNode::class);
    $restored = NodeMetadata::fromArray(var_export_round_trip($original->toArray()));

    expect($restored->toArray())->toBe($original->toArray())
        ->and($restored->effect)->toBe(Effect::Read);
});

it('only describes concrete classes marked #[Node]', function () {
    expect(NodeMetadata::describes(ChatSendMessageNode::class))->toBeTrue()
        ->and(NodeMetadata::describes(NotANode::class))->toBeFalse()
        ->and(NodeMetadata::describes(AbstractChatNode::class))->toBeFalse();
});

it('drops the integration folder from the class name only when it leads', function () {
    expect(TypeNamer::typeFor('Agent1o1\\Toolbox\\Integrations\\Email\\EmailSendToManyNode', new Integration('smtp', 'Email', 'email')))
        ->toBe('email_send_to_many')
        ->and(TypeNamer::typeFor('Agent1o1\\Toolbox\\Integrations\\Gmail\\SendNode', new Integration('gmail', 'Gmail')))
        ->toBe('gmail_send');
});

it('inherits the effect and trigger settings a subclass does not restate', function () {
    $metadata = NodeMetadata::for(ChatListEditedMessagesNode::class);

    expect($metadata->type)->toBe('chat_list_edited_messages')
        ->and($metadata->name)->toBe('List Edited Messages')
        ->and($metadata->effect)->toBe(Effect::Read)
        ->and($metadata->trigger->name)->toBe('Message edited')
        ->and($metadata->trigger->itemsPath)->toBe('messages')
        ->and($metadata->trigger->pollMinutes)->toBe(15)
        ->and($metadata->trigger->newestFirst)->toBeTrue();
});

/**
 * @param  array<string, mixed>  $data
 * @return array<string, mixed>
 */
function var_export_round_trip(array $data): array
{
    $path = tempnam(sys_get_temp_dir(), 'node-kit');
    file_put_contents($path, '<?php return '.var_export($data, true).';');

    try {
        return require $path;
    } finally {
        unlink($path);
    }
}
