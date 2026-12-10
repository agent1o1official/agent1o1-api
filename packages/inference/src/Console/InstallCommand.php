<?php

namespace Agent1o1\Inference\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Publishes the package's config and migration into the app, then offers to
 * run the migration. The published migration is the app's own from then on,
 * so it is published once: Laravel dates each copy, and a second copy would
 * create the same tables again.
 */
#[Signature('inference:install')]
#[Description('Publish the inference config and migration.')]
class InstallCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'inference-config']);

        if (File::glob(database_path('migrations/*_create_inference_tables.php')) === []) {
            $this->call('vendor:publish', ['--tag' => 'inference-migrations']);
        } else {
            $this->components->info('The inference migration is already published.');
        }

        if ($this->confirm('Run the migrations now?', true)) {
            $this->call('migrate');
        }

        return self::SUCCESS;
    }
}
