# agent1o1/toolbox

Every action the platform can perform: integrations, data steps, the node framework and the HTTP client.

A private package of the Agent1o1 platform. The app installs it from `packages/toolbox` through a Composer path repository.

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
