<?php

namespace App\Console\Commands\Channels;

use App\Services\Channels\ChannelDoctor;
use Illuminate\Console\Command;

/**
 * Checks this environment is set up for agent channels: each channel's keys,
 * the endpoints to paste into each platform, the queue workers and tables.
 * Reads configuration only, so it's safe to run on any server. Fails when a
 * channel is half set up or the platform is missing something; a channel
 * that is entirely off is fine.
 */
class ChannelDoctorCommand extends Command
{
    protected $signature = 'channels:doctor {--json : Print the checks as JSON}';

    protected $description = 'Check agent channels (Slack, email, Teams, Discord, Telegram, WhatsApp, hosted pages) are set up here.';

    public function handle(ChannelDoctor $doctor): int
    {
        $checks = $doctor->checks();
        $problems = $doctor->platformProblems();

        if ($this->option('json')) {
            $this->line((string) json_encode(['channels' => $checks, 'problems' => $problems], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            foreach ($checks as $check) {
                $this->newLine();
                $this->line(match ($check['status']) {
                    'ok' => "<info>✓ {$check['label']}</info>",
                    'off' => "<comment>– {$check['label']}: off</comment>",
                    default => "<error>✗ {$check['label']}: missing ".implode(', ', $check['missing']).'</error>',
                });

                foreach ($check['endpoints'] as $name => $url) {
                    $this->line("    {$name}: {$url}");
                }

                foreach ($check['notes'] as $note) {
                    $this->line("    {$note}");
                }
            }

            $this->newLine();

            foreach ($problems as $problem) {
                $this->error($problem);
            }

            if ($problems === []) {
                $this->info('Queues and tables are in place.');
            }
        }

        $incomplete = array_filter($checks, fn (array $check): bool => $check['status'] === 'incomplete');

        return $incomplete === [] && $problems === [] ? self::SUCCESS : self::FAILURE;
    }
}
