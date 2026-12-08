<?php

use Agent1o1\NodeKit\Discovery\NodeDiscoverer;
use Agent1o1\NodeKit\Discovery\NodeManifest;
use Agent1o1\NodeKit\Metadata\NodeMetadata;
use Illuminate\Filesystem\Filesystem;
use Tests\Unit\NodeKit\Fixtures\AskAiNode;
use Tests\Unit\NodeKit\Fixtures\Chat\ChatListEditedMessagesNode;
use Tests\Unit\NodeKit\Fixtures\Chat\ChatListNewMessagesNode;
use Tests\Unit\NodeKit\Fixtures\Chat\ChatSendMessageNode;

beforeEach(function () {
    NodeMetadata::flush();
    $this->cachePath = sys_get_temp_dir().'/node-kit-test-'.uniqid().'.php';
    $this->manifest = new NodeManifest(
        new NodeDiscoverer(['Tests\\Unit\\NodeKit\\Fixtures' => __DIR__.'/Fixtures']),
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

it('refuses two classes that claim the same type', function () {
    (new NodeDiscoverer(['Tests\\Unit\\NodeKit\\Duplicates' => __DIR__.'/Duplicates']))->discover();
})->throws(LogicException::class, 'Node type [same] is claimed by both');
