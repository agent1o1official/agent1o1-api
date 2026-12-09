<?php

use App\Ai\Tools\Workspace\WorkflowTool;
use App\Jobs\Agents\ResumeAgentNodeJob;
use App\Listeners\Workflows\RecordRunCreditUsage;
use App\Models\Agents\Agent;
use App\Models\Runs\Run;
use App\Models\Workflows\Folder;
use App\Models\Workflows\Tag;
use App\Nodes\DataTransform\PageToMarkdownNode;
use App\Nodes\DataTransform\StringNode;
use App\Nodes\DataTransform\TableNode;
use App\Nodes\Integrations\GoogleSheets\GoogleSheetsCreateSpreadsheetNode;
use App\Nodes\Integrations\Tavily\TavilyExtractNode;
use App\Nodes\Integrations\Tavily\TavilySearchNode;
use App\Services\Agents\Approvals\TrustRules;
use App\Services\Agents\Tools\ConnectedTools;
use App\Services\Workflows\Engine\RunCanceller;
use App\Services\Workflows\NodeOptions\Sources\WorkspaceOptions;
use App\Services\Workflows\WorkflowRunner;

/**
 * The code that becomes the workflows package and the agents package. The two
 * must not use each other, and the nodes (the future toolbox package) must
 * use neither. `App\Enums\Agents` is left out on purpose: `ActionEffect` lives
 * there today but belongs to the nodes.
 */
$workflowEngine = [
    'App\Services\Workflows',
    'App\Models\Workflows',
    'App\Models\Runs',
    'App\Actions\Workflows',
    'App\Jobs\Workflows',
    'App\Events\Workflows',
    'App\Events\Runs',
    'App\Listeners\Workflows',
    'App\Nodes\FlowLogic',
    'App\Nodes\TriggersEvents',
    'App\Nodes\InputsOutputs',
];

$agentEngine = [
    'App\Services\Agents',
    'App\Models\Agents',
    'App\Actions\Agents',
    'App\Jobs\Agents',
    'App\Jobs\Knowledge',
    'App\Events\Agents',
    'App\Listeners\Agents',
    'App\Ai\Runtime',
    'App\Ai\Agents\Workspace',
    'App\Ai\Agents\Judges',
    'App\Ai\Tools\Workspace',
    'App\Ai\Tools\Memory',
    'App\Ai\Tools\Knowledge',
    'App\Ai\Tools\History',
    'App\Ai\Tools\Skills',
    'App\Ai\Tools\FollowUps',
    'App\Ai\Tools\Concerns',
];

/**
 * Runs stay usable by agents until the agents package gets its own run
 * interface, so they are not forbidden to agent code yet.
 */
$workflowEngineWithoutRuns = array_values(array_diff($workflowEngine, ['App\Models\Runs', 'App\Events\Runs']));

/**
 * Known crossings: the agent step inside the workflow runner, folders and tags
 * that agents share, the run model's agent relations and its credit listener,
 * and the agent dropdown source. Each one moves to the app or behind an
 * interface while the packages are built.
 */
arch('workflow code does not use agent code')
    ->expect($workflowEngine)
    ->not->toUse($agentEngine)
    ->ignoring([
        Folder::class,
        RecordRunCreditUsage::class,
        Run::class,
        RunCanceller::class,
        Tag::class,
        WorkflowRunner::class,
        WorkspaceOptions::class,
    ]);

/**
 * Known crossings: workflows used as agent tools, resuming an agent step inside
 * a workflow, and the agent model's folder, tag and workflow relations. They
 * move to app/Bridges and to the app's own Agent model.
 */
arch('agent code does not use workflow code')
    ->expect($agentEngine)
    ->not->toUse($workflowEngineWithoutRuns)
    ->ignoring([
        Agent::class,
        ConnectedTools::class,
        ResumeAgentNodeJob::class,
        TrustRules::class,
        WorkflowTool::class,
    ]);

/**
 * Known crossings: helpers the nodes need that still live in the engines
 * (`UntrustedContent`, `ConditionEvaluator` and a Google Sheets options
 * source). They move into the toolbox package with the nodes.
 */
arch('node code does not use either engine')
    ->expect(['App\Nodes\Integrations', 'App\Nodes\DataTransform', 'App\Integrations'])
    ->not->toUse([...$agentEngine, ...$workflowEngineWithoutRuns])
    ->ignoring([
        GoogleSheetsCreateSpreadsheetNode::class,
        PageToMarkdownNode::class,
        StringNode::class,
        TableNode::class,
        TavilyExtractNode::class,
        TavilySearchNode::class,
    ]);
