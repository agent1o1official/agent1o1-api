<?php

use Agent1o1\Inference\AiAutomation\AskAiNode;
use Agent1o1\Toolbox\DataTransform\ArrayNode;
use Agent1o1\Toolbox\DataTransform\CallApiNode;
use Agent1o1\Toolbox\DataTransform\DateTimeNode;
use Agent1o1\Toolbox\DataTransform\JsonNode;
use Agent1o1\Toolbox\DataTransform\MathNode;
use Agent1o1\Toolbox\DataTransform\RunCodeNode;
use Agent1o1\Toolbox\DataTransform\SetVariableNode;
use Agent1o1\Toolbox\DataTransform\StringNode;
use Agent1o1\Toolbox\DataTransform\TransformNode;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\NodeRegistry;
use Agent1o1\Workflows\FlowLogic\FilterNode;
use Agent1o1\Workflows\FlowLogic\RouterNode;
use App\Models\Nodes\NodeCategory;
use App\Services\Workflows\NodeCatalog;

it('registers every minimal built-in node under its own type string', function () {
    $registry = app(NodeRegistry::class);

    $expected = [
        'transform' => TransformNode::class,
        'call_api' => CallApiNode::class,
        'run_code' => RunCodeNode::class,
        'router' => RouterNode::class,
        'filter' => FilterNode::class,
        'ask_ai' => AskAiNode::class,
        'set_variable' => SetVariableNode::class,
        'string' => StringNode::class,
        'json' => JsonNode::class,
        'array' => ArrayNode::class,
        'math' => MathNode::class,
        'date_time' => DateTimeNode::class,
    ];

    foreach ($expected as $type => $class) {
        expect($registry->has($type))->toBeTrue();

        $node = $registry->resolve($type);

        expect($node)->toBeInstanceOf(NodeContract::class)
            ->and($node)->toBeInstanceOf($class)
            ->and($node->type())->toBe($type);
    }
});

it('throws for an unregistered node type', function () {
    app(NodeRegistry::class)->resolve('does-not-exist');
})->throws(InvalidArgumentException::class);

it('throws for a custom node type since the executor is not built yet', function () {
    app(NodeRegistry::class)->resolve('custom:1');
})->throws(InvalidArgumentException::class);

it('gives core nodes their own icon and app nodes their category icon', function () {
    NodeCategory::factory()->create(['slug' => 'data-transform', 'icon' => 'shuffle']);
    NodeCategory::factory()->create(['slug' => 'flow-logic', 'icon' => 'git-branch']);
    NodeCategory::factory()->create(['slug' => 'github', 'icon' => 'github']);

    $icons = collect(app(NodeCatalog::class)->catalog())->pluck('icon', 'type');

    expect($icons['call_api'])->toBe('api')
        ->and($icons['run_code'])->toBe('source-code')
        ->and($icons['loop'])->toBe('repeat')
        ->and($icons['github_list_repos'])->toBe('github');
});
