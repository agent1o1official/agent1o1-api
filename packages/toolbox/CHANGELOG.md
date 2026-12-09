# Changelog

## Unreleased

- Took in the former `agent1o1/api-client` package as `Agent1o1\Toolbox\Http` and `agent1o1/node-kit` as `Agent1o1\Toolbox\Nodes`, with their tests. Their settings moved from `config/node-kit.php` to `toolbox.nodes` in `config/toolbox.php`, and `ToolboxServiceProvider` now registers the node commands.

## 1.0.0

- Base package: service provider, configuration file and Testbench test setup.
