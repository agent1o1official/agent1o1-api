<?php

namespace Agent1o1\Agents\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Publishes the package's config and migration into the app, then offers to
 * run the migration. The published migration is the app's own from then on.
 */
#[Signature('agents:install')]
#[Description('Publish the agents config and migration.')]
class InstallCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'agents-config']);
        $this->call('vendor:publish', ['--tag' => 'agents-migrations']);

        if ($this->confirm('Run the migrations now?', true)) {
            $this->call('migrate');
        }

        return self::SUCCESS;
    }
}
