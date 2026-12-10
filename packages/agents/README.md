# agent1o1/agents

Runs AI agents: the turn loop, tools, approvals, knowledge, skills, evaluations and reflection.

A private package of the Agent1o1 platform. The app installs it from `packages/agents` through a Composer path repository.

## Contents

- `Models`: `Agent` with its `AgentSession`s, `AgentMessage`s, `AgentAction`s, `AgentPlan`s, `AgentVersion`s and `AgentMemory`s; `Skill`s with their references, scripts and `SkillSource`s; `KnowledgeSource`s and the `DocumentEmbedding`s they are read into; eval suites, cases, runs and results; session evaluations; reflections and reflection runs; their settings; `SubagentTask`s, tool bindings and the workspace's agent policy.
- The turn, at the root: `AgentRunner` runs one turn of a conversation (`AgentTurn`, `StreamedTurn`, `TurnStops`). `ToolRegistry` gathers an agent's tools from tool groups (`Tools\ToolGroup`), `SkillInjector` writes its instructions, and `Runtime` keeps the conversation within the model's context and step limits.
- `Prompts`: `WorkspaceAgent` (a conversation) and `EmbeddedAgent` (an agent step), and the `Judges` that grade evals and sessions, review risky actions and propose reflections.
- `Approvals`: weighing each tool call (`ActionGate`, `ActionGuard`, `AutonomyResolver`), pausing on the ones a member must decide, and running them once decided (`AgentActionExecutor`).
- Knowledge and memory: `KnowledgeBase` embeds and searches a workspace's knowledge, `Knowledge\KnowledgeSync` reads synced sources, and `KnowledgeCitations`, `ConversationSearch` and `RecentConversations` bring the right context into a turn.
- Getting better: `EvalRunner` and `AssertionGrader`, `SessionEvaluator`, `ReflectionAnalyzer` and `ReflectionApplier`, and `AgentVersioner` for the versions they compare.
- `Tools`: the agent's own tools (memory, knowledge, history, skills, questions, subagents, self-updates, the web) and the judges' `Submissions`.
- `Jobs`, on the queues named in `agents.queues`; the background ones run on `agents.connections.background`. `Events`: `AgentActionsPending`, `AgentActionsUpdated`, `SessionNeedsAttention`, `EvalRegressed` and `ReflectionReportReady`. The provider schedules a session's grading when its turn's run completes (`ScheduleSessionEvaluation`).

## What the app provides

The app extends the models with its own relations (workspace, member, artifacts, credits, channels, triggers, workflows, folders, tags) and factories, and names them with the toolbox's `AppModels::useModel()`. Every model this package loads or creates is then the app's (`BecomesAppModel`). `AgentKnowledgeCollection`, `AgentToolBinding` and `SubagentTask` are used as they are. A relation the app narrows to its own model is declared covariant here (`HasMany<covariant AgentSession, $this>`).

It binds the `Contracts`:

- `AgentBilling`: whether a turn may start, holding what it spends while it runs, and charging for embeddings, action reviews and tool steps.
- `MemberPermissions`: what a member may let an agent do.
- `ReadsKnowledgeSources`: the `Knowledge\KnowledgeReader` for each kind of source.
- `TurnAttachments`: storing and loading the files a member attaches to a message.
- `MemberTimezone`: the timezone a turn runs in.
- `ConversationAudience`: whether a conversation is one person's.

It passes `ToolRegistry` its ordered tool groups, its own among them (skills from GitHub, connected apps and workflows, follow-ups, artifacts). Its billing exceptions implement `Exceptions\UsageBlocked`, `OutOfCredits` and `PlanLimitReached`. It sets `agents.connections.background` to its long-running connection, and listens to the events it needs: notifications and live updates.

## Dependencies

Builds on `toolbox` and `inference`. Uses nothing from the app, and never `workflows`: the two engines stay separate, and only the app connects them. `tests/ArchTest.php` enforces this.

## Installation

```bash
composer require "agent1o1/agents:^1.0"
```

Laravel discovers `AgentsServiceProvider` on its own. `php artisan about` lists the installed version under "Agent1o1".

## Database

The tables this package owns are created by one migration, `database/migrations/*_create_agents_tables.php`. The package does not run it: `php artisan agents:install` publishes it (and the config) into the app, where Laravel gives it the current date, and offers to migrate. Publish only the migration with `php artisan vendor:publish --tag=agents-migrations`. Keys to tables only the app has (folders, plans, connector credentials) are left to the app.

## Development

Run these inside `packages/agents`:

```bash
composer update     # install this package's own tools into its vendor/
composer test       # Pest, on a bare Laravel app (Orchestra Testbench)
composer analyse    # PHPStan
composer format     # Pint
```

Create classes with Canvas, the `make:` commands for packages, for example `vendor/bin/canvas make:interface Contracts/ChargesTurns`.
