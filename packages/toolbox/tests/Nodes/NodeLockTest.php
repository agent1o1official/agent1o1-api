<?php

use Agent1o1\Toolbox\Nodes\Lock\NodeLock;
use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->path = sys_get_temp_dir().'/node-kit-lock-'.uniqid().'.json';
    $this->lock = new NodeLock(new Filesystem, $this->path);
    $this->described = [
        'slack_post' => ['source' => 'App\\SlackPostNode', 'name' => 'Slack: Post', 'description' => ['schema' => ['a' => 1]]],
        'ask_ai' => ['source' => 'App\\AskAiNode', 'name' => 'Ask AI', 'description' => ['schema' => []]],
    ];
});

afterEach(function () {
    if (is_file($this->path)) {
        unlink($this->path);
    }
});

it('writes entries sorted by type and reads them back', function () {
    $this->lock->write($this->lock->entriesFor($this->described));

    expect(array_keys($this->lock->read()))->toBe(['ask_ai', 'slack_post'])
        ->and($this->lock->read()['slack_post']['hash'])->toBe(NodeLock::hash(['schema' => ['a' => 1]]));
});

it('finds no difference when nothing changed', function () {
    $entries = $this->lock->entriesFor($this->described);

    expect($this->lock->diff($entries, $entries)->isClean())->toBeTrue();
});

it('reports missing, added, changed and moved types', function () {
    $locked = $this->lock->entriesFor($this->described);

    $current = $this->described;
    unset($current['ask_ai']);
    $current['slack_post']['description'] = ['schema' => ['a' => 2]];
    $current['slack_post']['source'] = 'App\\Slack\\PostNode';
    $current['new_node'] = ['source' => 'App\\NewNode', 'name' => 'New', 'description' => []];

    $diff = $this->lock->diff($locked, $this->lock->entriesFor($current));

    expect($diff->missing)->toBe(['ask_ai'])
        ->and($diff->added)->toBe(['new_node'])
        ->and($diff->changed)->toBe(['slack_post'])
        ->and($diff->moved)->toBe(['slack_post'])
        ->and($diff->isClean())->toBeFalse();
});

it('treats field order as part of the description', function () {
    expect(NodeLock::hash(['properties' => ['a' => 1, 'b' => 2]]))
        ->not->toBe(NodeLock::hash(['properties' => ['b' => 2, 'a' => 1]]));
});
