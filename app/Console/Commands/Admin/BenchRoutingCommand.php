<?php

namespace App\Console\Commands\Admin;

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Access\CredentialRef;
use Agent1o1\Inference\Access\RoutePlanner;
use Agent1o1\Inference\Access\SourcePreference;
use Illuminate\Console\Command;

/**
 * Times how long planning where a model call runs takes, on this
 * catalog's real chains, with no key, with a workspace key and with a chosen
 * source. Planning reads no database, so this measures the work every call
 * adds. Run locally and report the numbers; nothing is gated on them.
 */
class BenchRoutingCommand extends Command
{
    protected $signature = 'models:bench-routing {--iterations=5000 : Calls planned per case}';

    protected $description = 'Times call planning (p50 / p95 in microseconds) for this catalog.';

    public function handle(CatalogIndexRepository $catalog, RoutePlanner $planner): int
    {
        $index = $catalog->get();
        $chains = [];

        foreach (array_keys($index->entries) as $catalogId) {
            $routes = $index->enabledRoutes($catalogId);

            if ($routes !== []) {
                $chains[] = [array_column(array_map(fn ($route): array => ['p' => $route->provider, 'm' => $route->modelId], $routes), 'm', 'p'), $routes[0]];
            }
        }

        if ($chains === []) {
            $this->warn('The catalog has no enabled routes to plan.');

            return self::SUCCESS;
        }

        $iterations = max(1, (int) $this->option('iterations'));
        $configured = fn (string $provider): bool => true;
        $priced = fn (string $provider, ?string $model): bool => true;
        $rows = [];

        foreach (['automatic, no key' => 'none', 'automatic, workspace key' => 'key', 'chosen source' => 'chosen'] as $case => $mode) {
            $timings = [];

            for ($i = 0; $i < $iterations; $i++) {
                [$chain, $route] = $chains[$i % count($chains)];
                $provider = (string) array_key_first($chain);
                $credentials = $mode === 'key' ? [$provider => new CredentialRef('bench', $provider, false, null, true, 0, null)] : [];
                $start = hrtime(true);

                $index->entryForChain($chain);
                $planner->plan($chain, $credentials, true, $configured, $priced, $mode === 'chosen' ? SourcePreference::platform($route->id) : null, $mode === 'chosen' ? $route : null);

                $timings[] = (hrtime(true) - $start) / 1000;
            }

            sort($timings);
            $rows[] = [$case, number_format($timings[(int) floor(count($timings) * 0.5)], 1), number_format($timings[(int) floor(count($timings) * 0.95)], 1)];
        }

        $this->table(['Case', 'p50 µs', 'p95 µs'], $rows);
        $this->line(sprintf('%d model(s), %d call(s) per case.', count($chains), $iterations));

        return self::SUCCESS;
    }
}
