# agent1o1/workflows

Runs workflow graphs: validation, execution, runs and node runs.

A private package of the Agent1o1 platform. The app installs it from `packages/workflows` through a Composer path repository.

## Dependencies

Builds on `toolbox` and `inference`. Uses nothing from the app, and never `agents`: the two engines stay separate, and only the app connects them. `tests/ArchTest.php` enforces this.

## Installation

```bash
composer require "agent1o1/workflows:^1.0"
```

Laravel discovers `WorkflowsServiceProvider` on its own. `php artisan about` lists the installed version under "Agent1o1".

## Database

The tables this package owns have their migrations in `database/migrations`. The provider loads them with `loadMigrationsFrom`. Moved migrations keep their original file names, so Laravel sees them as already run.

## Development

Run these inside `packages/workflows`:

```bash
composer update     # install this package's own tools into its vendor/
composer test       # Pest, on a bare Laravel app (Orchestra Testbench)
composer analyse    # PHPStan
composer format     # Pint
```

Create classes with Canvas, the `make:` commands for packages, for example `vendor/bin/canvas make:interface Contracts/ResolvesSecrets`.
