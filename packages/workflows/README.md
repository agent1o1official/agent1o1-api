# agent1o1/workflows

Runs workflow graphs: validation, execution, runs and node runs.

A private package of the Agent1o1 platform. The app installs it from `packages/workflows` through a Composer path repository.

## Contents

- `Models`: `Workflow` with its `WorkflowNode`s, `WorkflowEdge`s and published `WorkflowVersion`s, and `Run`, `NodeRun` and `WorkflowApproval`. `Schedule` works out when a schedule trigger is next due.
- The engine, at the root and in `Engine`: `WorkflowRunner` runs one step at a time, `Engine\GraphAdvancer` works out what comes next, and the rest handle loops, sub-workflows, joins, breakpoints, failures, cancelling and lost jobs. `GraphValidator`, `ConfigSchemaValidator` and `LoopModeCompiler` check and prepare a graph before it is published; `TemplateResolver` and `ExpressionEvaluator` fill a step's config from earlier steps.
- `Actions`: start, cancel and retry a run. `Jobs`: `ExecuteNodeJob` and `DispatchNextNodesJob`, on the queues named in `workflows.queues`.
- `Events`: what happened to a run (`RunCompleted`, `RunFailed` and `RunCancelled` are the toolbox's; `RunCancelling`, `RunStatusUpdated`, `NodeRunStatusUpdated`, `ApprovalRequested`, `StepAwaitsApproval`) and `PublishingVersion`, inside the publish transaction.
- `FlowLogic`, `TriggersEvents` and `InputsOutputs`: the flow, trigger and input/output steps. The provider adds these folders to node discovery.

## What the app provides

The app extends `Run`, `NodeRun`, `Workflow` and `WorkflowVersion` with its own relations (workspace, member, agents, credits, pages, folders, tags) and names its models with the toolbox's `AppModels::useModel()`. Every model this package loads or creates is then the app's (`BecomesAppModel`). `Run` extends the toolbox's shared `Run`. A relation the app narrows to its own model is declared covariant here (`HasMany<covariant NodeRun, $this>`).

It binds the `Contracts`:

- `RunBudget`: whether a run may start, whether it is within budget, and holding what an AI step spends while it runs.
- `ResolvesSecrets`: the workspace's secrets and variables a step's config refers to.
- `NodeTypes`: whether a node may be placed in a workflow, and its config schema.

It listens to the events it needs: broadcasting status changes, notifying approvers, tying an agent's actions to a paused step, calling them off when a run is cancelled, and syncing triggers when a version goes live.

## Dependencies

Builds on `toolbox` and `inference`. Uses nothing from the app, and never `agents`: the two engines stay separate, and only the app connects them. `tests/ArchTest.php` enforces this.

## Installation

```bash
composer require "agent1o1/workflows:^1.0"
```

Laravel discovers `WorkflowsServiceProvider` on its own. `php artisan about` lists the installed version under "Agent1o1".

## Database

The tables this package owns are created by one migration, `database/migrations/*_create_workflows_tables.php`. The package does not run it: `php artisan workflows:install` publishes it (and the config) into the app, where Laravel gives it the current date, and offers to migrate. Publish only the migration with `php artisan vendor:publish --tag=workflows-migrations`. Keys to tables only the app has (folders, plans, connector credentials) are left to the app.

## Development

Run these inside `packages/workflows`:

```bash
composer update     # install this package's own tools into its vendor/
composer test       # Pest, on a bare Laravel app (Orchestra Testbench)
composer analyse    # PHPStan
composer format     # Pint
```

Create classes with Canvas, the `make:` commands for packages, for example `vendor/bin/canvas make:interface Contracts/ResolvesSecrets`.
