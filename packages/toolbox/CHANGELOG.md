# Changelog

## Unreleased

- Added `Credentials\ResolvesCredentials`, which the app implements, and moved `CredentialCheck`, `CredentialCheckResult` and `CrmAccessTokens` here from the app, with `ConnectorException` and the OAuth token client under `Integrations`. `CredentialCheck` now takes the account's fields, connector key and a token callback instead of the app's model, and `ConnectorException`'s helpers take names instead of models.
- Added `Runs\RunContext`, the run a node executes in, and moved `RunStatus` here from the app (`App\Enums\RunStatus` is now `Agent1o1\Toolbox\Runs\RunStatus`). Nodes now take a `RunContext` instead of the app's run model.
- Took in the former `agent1o1/api-client` package as `Agent1o1\Toolbox\Http` and `agent1o1/node-kit` as `Agent1o1\Toolbox\Nodes`, with their tests. Their settings moved from `config/node-kit.php` to `toolbox.nodes` in `config/toolbox.php`, and `ToolboxServiceProvider` now registers the node commands.

## 1.0.0

- Base package: service provider, configuration file and Testbench test setup.
