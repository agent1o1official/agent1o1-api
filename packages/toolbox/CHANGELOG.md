# Changelog

## Unreleased

- Added `Runs\RunContext`, the run a node executes in, and moved `RunStatus` here from the app (`App\Enums\RunStatus` is now `Agent1o1\Toolbox\Runs\RunStatus`). Nodes now take a `RunContext` instead of the app's run model.
- Took in the former `agent1o1/api-client` package as `Agent1o1\Toolbox\Http` and `agent1o1/node-kit` as `Agent1o1\Toolbox\Nodes`, with their tests. Their settings moved from `config/node-kit.php` to `toolbox.nodes` in `config/toolbox.php`, and `ToolboxServiceProvider` now registers the node commands.

## 1.0.0

- Base package: service provider, configuration file and Testbench test setup.
