<?php

use Agent1o1\Toolbox\Nodes\Discovery\NodeDiscoverer;
use Agent1o1\Toolbox\Nodes\Discovery\NodeManifest;
use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\AskAiNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\AbstractChatNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\ChatListEditedMessagesNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\ChatListNewMessagesNode;
use Agent1o1\Toolbox\Tests\Nodes\Fixtures\Chat\ChatSendMessageNode;
use Agent1o1\Toolbox\Tests\Nodes\Plugins\ChatPlugin;
use Agent1o1\Toolbox\Tests\Nodes\Plugins\MailPlugin;
use Agent1o1\Toolbox\Tests\Nodes\Plugins\Plugin;
use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    NodeMetadata::flush();
    $this->cachePath = sys_get_temp_dir().'/node-kit-test-'.uniqid().'.php';
    $this->manifest = new NodeManifest(
        new NodeDiscoverer(
            ['Agent1o1\\Toolbox\\Tests\\Nodes\\Fixtures' => __DIR__.'/Fixtures'],
            [Plugin::class => ['Agent1o1\\Toolbox\\Tests\\Nodes\\Plugins' => __DIR__.'/Plugins']],
        ),
        new Filesystem,
        $this->cachePath,
    );
});

afterEach(function () {
    if (is_file($this->cachePath)) {
        unlink($this->cachePath);
    }
});

it('finds every node under a folder, sorted by type, skipping everything else', function () {
    expect($this->manifest->classes())->toBe([
        'ask_ai' => AskAiNode::class,
        'chat_list_edited_messages' => ChatListEditedMessagesNode::class,
        'chat_new_messages' => ChatListNewMessagesNode::class,
        'chat_send_message' => ChatSendMessageNode::class,
    ]);
});

it('writes the cache and reads nodes back from it without scanning', function () {
    $written = $this->manifest->cache();

    expect(file_exists($this->cachePath))->toBeTrue();

    NodeMetadata::flush();
    $fromCache = new NodeManifest(new NodeDiscoverer([]), new Filesystem, $this->cachePath);

    expect($fromCache->isCached())->toBeTrue()
        ->and($fromCache->classes())->toBe(array_map(fn (NodeMetadata $metadata): string => $metadata->class, $written))
        ->and(NodeMetadata::for(ChatSendMessageNode::class)->displayName())->toBe('Chat: Send Message');
});

it('scans again once the cache is cleared', function () {
    $this->manifest->cache();
    $this->manifest->clear();

    expect(file_exists($this->cachePath))->toBeFalse()
        ->and($this->manifest->isCached())->toBeFalse()
        ->and($this->manifest->classes())->toHaveCount(4);
});

it('finds the class that declares each integration', function () {
    expect($this->manifest->integrations())->toBe(['chat_app' => AbstractChatNode::class])
        ->and($this->manifest->integration('chat_app'))->toBe(AbstractChatNode::class)
        ->and($this->manifest->integration('mail'))->toBeNull();
});

it('finds the concrete classes implementing a configured interface', function () {
    expect($this->manifest->implementations(Plugin::class))->toBe([ChatPlugin::class, MailPlugin::class]);
});

it('refuses an interface that is not configured for discovery', function () {
    $this->manifest->implementations(Countable::class);
})->throws(LogicException::class, 'is not listed in toolbox.nodes.implementations');

it('keeps integrations and implementations in the cache', function () {
    $this->manifest->cache();

    $fromCache = new NodeManifest(new NodeDiscoverer([]), new Filesystem, $this->cachePath);

    expect($fromCache->integrations())->toBe(['chat_app' => AbstractChatNode::class])
        ->and($fromCache->implementations(Plugin::class))->toBe([ChatPlugin::class, MailPlugin::class]);
});

it('refuses two classes that claim the same type', function () {
    (new NodeDiscoverer(['Agent1o1\\Toolbox\\Tests\\Nodes\\Duplicates' => __DIR__.'/Duplicates']))->discover();
})->throws(LogicException::class, 'Node type [same] is claimed by both');
