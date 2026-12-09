# agent1o1/inference

Every AI model call: model routing, keys, prices, spend limits and usage, plus the AI steps.

A private package of the Agent1o1 platform. The app installs it from `packages/inference` through a Composer path repository.

## Dependencies

Builds on `toolbox`. Uses nothing from the app, and never `workflows` or `agents`, which build on this package. `tests/ArchTest.php` enforces this.

## Installation

```bash
composer require "agent1o1/inference:^1.0"
```

Laravel discovers `InferenceServiceProvider` on its own. `php artisan about` lists the installed version under "Agent1o1".

## Database

The tables this package owns have their migrations in `database/migrations`. The provider loads them with `loadMigrationsFrom`. Moved migrations keep their original file names, so Laravel sees them as already run.

## Development

Run these inside `packages/inference`:

```bash
composer update     # install this package's own tools into its vendor/
composer test       # Pest, on a bare Laravel app (Orchestra Testbench)
composer analyse    # PHPStan
composer format     # Pint
```

Create classes with Canvas, the `make:` commands for packages, for example `vendor/bin/canvas make:interface Contracts/ChargesUsage`.
