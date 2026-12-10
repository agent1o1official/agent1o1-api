# agent1o1/inference

Every AI model call: model routing, keys, prices, spend limits and usage, plus the AI steps.

A private package of the Agent1o1 platform. The app installs it from `packages/inference` through a Composer path repository.

## Contents

- The model layer, at the root (`Agent1o1\Inference`): `ModelCatalogResolver` turns a catalog slug into the provider failover chain Laravel AI runs; `WorkspaceModels` knows a workspace's default model and which models it may pick or run; `ByokProviderRegistrar` runs a call on the workspace's own key when it has one; `ModelPrices` and `PriceGate` price a call and decide whether an unpriced one may run; `AiProviderSettings`, `ProviderPauses`, `OperatorEndpoints` and `EndpointRateLimiter` are the operator's switches; `AiProviderKeyChecker` and `AiProviderClient` talk to the providers themselves.
- `Access`: which model a member may use, on which key: `SeatContext`, `RoutePlanner`, `CatalogIndex`, `SourcePreference`, and `FailureMessage`, the one way a failed call is put into words for members.
- `Connect`: one-click connections to AI providers and the renewal of their tokens.
- `Models`, `Enums` and `Exceptions`: the model catalog, its routes, prices and price versions, the operator's endpoints, provider settings and pauses, workspaces' own keys, and their AI key policy, model settings and model preferences.
- `Prompts`: `AdHocPromptAgent`, a Laravel AI agent for a one-off prompt, and the traits other agents share (`HasGivenInstructions`, `SubmitsStructuredOutput`). `Support` holds `TimedPrompt`, `PromptResult`, `ToolSubmission` and `RetriesProviderConnections`, which the provider registers so a dropped connection to a provider is retried.
- `Usage` and `Observability`: tokens, what they cost in dollars (`UsagePricer`), and who a call belongs to (`AiCallContext`). Credits are the app's business, not this package's.
- `Events`: `UntrustedPriceCall`, raised when a platform call runs on a price that is not trusted yet.
- `AiAutomation`: the AI steps (Ask AI, summarize, classify, extract, translate, transcribe and the rest), built on `AbstractAiNode`. The provider adds this folder to node discovery. Keep each node directly in it: the folder name is part of the node's type. The AI steps that run agents or read the knowledge base stay with the agents.

## What the app provides

Plans, billing settings and the platform's secrets belong to the app. The package asks for them through `Contracts`, which the app binds:

- `PlanGate`: whether a workspace's plan includes a model.
- `PriceEnforcementSetting`: the operator's choice of price enforcement.
- `RedactsSecrets`: scrubs the platform's credentials out of text a workspace can read.

The package's models refer to the app's workspaces, users and plans by id only (`workspace_id`, `created_by`, `min_plan_id`), never through a relation, so the app looks them up itself.

It reads Laravel AI's `ai` config, the providers a workspace may bring its own key for (`byok`), and the fallback prices (`billing.model_prices`, `billing.unpriced_fallback`, `billing.cache_price_fallback`).

## Dependencies

Builds on `toolbox`. Uses nothing from the app, and never `workflows` or `agents`, which build on this package. `tests/ArchTest.php` enforces this.

## Installation

```bash
composer require "agent1o1/inference:^1.0"
```

Laravel discovers `InferenceServiceProvider` on its own. `php artisan about` lists the installed version under "Agent1o1".

## Database

The tables this package owns are created by one migration, `database/migrations/*_create_inference_tables.php`. The package does not run it: `php artisan inference:install` publishes it (and the config) into the app, where Laravel gives it the current date, and offers to migrate. Publish only the migration with `php artisan vendor:publish --tag=inference-migrations`. Keys to tables only the app has (folders, plans, connector credentials) are left to the app.

Factories for its models are in `database/factories` (`Agent1o1\Inference\Database\Factories`). A workspace's key or model preference needs a workspace from the app: give it one with `forWorkspace()` or a `workspace_id`.

## Development

Run these inside `packages/inference`:

```bash
composer update     # install this package's own tools into its vendor/
composer test       # Pest, on a bare Laravel app (Orchestra Testbench)
composer analyse    # PHPStan
composer format     # Pint
```

Create classes with Canvas, the `make:` commands for packages, for example `vendor/bin/canvas make:interface Contracts/ChargesUsage`.
