<?php

namespace App\Integrations\Observability;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Laravel\Pulse\Livewire\Card;
use Livewire\Attributes\Lazy;

/**
 * The Pulse dashboard card for what `ProviderCallsRecorder` records: per
 * provider, how many calls were made, how long they took, and how many
 * failed, were rate limited or never got an answer.
 */
#[Lazy]
class ProviderCallsCard extends Card
{
    public function render(): Renderable
    {
        [$entries, $time, $runAt] = $this->remember(fn (): Collection => $this->providers());

        return View::make('pulse.provider-calls', [
            'time' => $time,
            'runAt' => $runAt,
            'entries' => $entries,
        ]);
    }

    /**
     * @return Collection<int, covariant object>
     */
    private function providers(): Collection
    {
        $failures = $this->aggregate('provider_call_failure', 'count')->pluck('count', 'key');
        $rateLimited = $this->aggregate('provider_call_rate_limited', 'count')->pluck('count', 'key');
        $unreachable = $this->aggregate('provider_call_unreachable', 'count')->pluck('count', 'key');

        return $this->aggregate('provider_call', ['count', 'avg', 'max'], 'count')
            ->map(fn (object $row): object => (object) [
                'key' => $row->key,
                'count' => (int) $row->count,
                'avg' => (int) round((float) $row->avg),
                'max' => (int) $row->max,
                'failures' => (int) ($failures[$row->key] ?? 0),
                'rate_limited' => (int) ($rateLimited[$row->key] ?? 0),
                'unreachable' => (int) ($unreachable[$row->key] ?? 0),
            ]);
    }
}
