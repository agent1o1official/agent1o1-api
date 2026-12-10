# agent1o1/toolbox

Every action the platform can perform: integrations, data steps, the node framework and the HTTP client.

A private package of the Agent1o1 platform. The app installs it from `packages/toolbox` through a Composer path repository.

## Contents

- `Http`: the client every integration calls a provider through: authentication, query strings, retries, pagination, error formats and streamed downloads (`Agent1o1\Toolbox\Http`). `Http\Safety` keeps outbound calls off private networks: `SsrfGuard`, `GuardedHttp`, `EndpointUrlGuard` and the `SafeOutboundUrl` validation rule.
- `DataTransform`: the built-in data steps that need no connected app: JSON, text, tables, maths, dates, CSV, PDF, Word and spreadsheet files, web pages and API calls (`Agent1o1\Toolbox\DataTransform`). Discovered the same way as the integrations.
- `Web`: reading web pages: `WebFetcher` and `HtmlDocument` (`Agent1o1\Toolbox\Web`).
- `Documents`: `DocumentRenderer` turns Markdown and tables into PDF, Word and Excel files (`Agent1o1\Toolbox\Documents`).
- `Support`: `ConditionEvaluator` (one meaning for every "value, operator, compare-to" condition), `UntrustedContent`, `PresenceTracker` and `Timezones` (`Agent1o1\Toolbox\Support`).
- `Credentials`: `ResolvesCredentials`, how a node finds and logs in with the connected account a step uses (the app implements it, always scoped to the workspace); `CredentialCheck` and `CredentialCheckResult` for testing an account; `CrmAccessTokens` for the Salesforce and Zoho logins; and the team or personal scope a stored credential has (`ConnectorCredentialScope`), with who may see it and its one default per group (`Concerns\HasScopedVisibility`). `ConnectorCredential` is the stored credential (the app creates its table and extends it), and `AccessTokens` turns one into a token a provider accepts, refreshing it when needed (the app implements it) (`Agent1o1\Toolbox\Credentials`).
- `Integrations`: one folder per connected app (Slack, Stripe, GitHub and the rest) holding its API client, its nodes, its dropdown source and, where the app pushes changes, its webhook `*Source` and `*Ingress`, plus the shared `Concerns`, `ApiKeyServiceClient`, `OAuth\OAuthTokenClient` and `ConnectorException` (`Agent1o1\Toolbox\Integrations`). The provider adds this folder to node discovery, so a new integration needs no config. Keep each node directly in its integration's folder: the folder name is part of the node's type.
- `Triggers`: what an integration needs to push its changes instead of being polled: the `Contracts` (`PushTriggerSource`, `WatchedTriggerSource`, `ItemPushSource`, `ProviderIngress` and the rest), the shared `AbstractWatchedSource`, `AbstractTokenWatchedSource` and `AbstractTokenIngress`, `WatchRefusedException`, `SubscriptionStatus`, and the `Trigger` and `ProviderWatch` models they read (the app creates the tables, extends the models and runs the trigger engine) (`Agent1o1\Toolbox\Triggers`). `Nodes\DiscoversNodes` finds each integration's sources and ingresses with its nodes.
- `Runs`: the `Run` every engine shares (a workflow run, or an agent's turn, eval, reflection or grading), its lifecycle (`markRunning()`, `markCompleted()`, `markFailed()`) and events (`RunCompleted`, `RunFailed`, `RunCancelled`), `RunStatus`, `TriggerType` and `RunStateException`. `RunContext` is what a node may know about the run it executes in. The `runs` table belongs to the workflows package, whose `Run` adds the workflow's relations. `DescribesFailures` words a failure for members; the inference package binds it (`Agent1o1\Toolbox\Runs`).
- `Support\AppModels` and `BecomesAppModel`: the app names the models it extends a package's with, and every instance the packages make is then the app's.
- `Nodes`: the node framework: `#[Node]`, `#[Integration]` and `#[Trigger]` attributes, config schemas, discovery, the node lock, and the `nodes:list`, `nodes:cache`, `nodes:clear`, `nodes:lock` and `nodes:check` commands (`Agent1o1\Toolbox\Nodes`). `Nodes\Contracts` holds what a node can implement (`NodeContract`, `DeclaresEffect`, `SupportsTriggerMode` and the rest), `Nodes\Enums` holds `ActionEffect` and `NodeCategory`, `Nodes\Concerns` the traits every node shares, and `Nodes\Options` the dropdown sources a node's fields load their choices from (`OptionsSource`, `HttpOptionsSource`, `NodeOptionsQuery`). Another package adds its own node folder with `Nodes\DiscoversNodes` in its service provider.

Its settings live under `toolbox.nodes` (`config/toolbox.php`): the folders to scan for nodes, the interfaces whose classes are discovered with them, the cache file and the lock file.

## Dependencies

None from the app or from the other Agent1o1 packages. `inference`, `workflows` and `agents` build on this package, never the other way round. `tests/ArchTest.php` enforces this.

## Installation

```bash
composer require "agent1o1/toolbox:^1.0"
```

Laravel discovers `ToolboxServiceProvider` on its own. `php artisan about` lists the installed version under "Agent1o1".

## Development

Run these inside `packages/toolbox`:

```bash
composer update     # install this package's own tools into its vendor/
composer test       # Pest, on a bare Laravel app (Orchestra Testbench)
composer analyse    # PHPStan
composer format     # Pint
```

Create classes with Canvas, the `make:` commands for packages, for example `vendor/bin/canvas make:interface Contracts/ResolvesCredentials`.
