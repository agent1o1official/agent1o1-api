<?php

namespace App\Integrations\Observability;

use Agent1o1\Toolbox\Http\Events\ApiCallFinished;
use Laravel\Pulse\Facades\Pulse;

/**
 * A Pulse recorder (registered in `config/pulse.php`) fed by every call an
 * API client makes, so each provider is watched the same way whichever
 * node, channel or service called it. Shown on the dashboard by
 * `ProviderCallsCard`. Keys are the client's name, such as "Slack".
 *
 * - `provider_call`: how long each call took, retries included.
 * - `provider_call_failure`: calls the client counted as failed.
 * - `provider_call_rate_limited`: calls the provider answered with a 429.
 * - `provider_call_unreachable`: calls that never got an answer.
 */
class ProviderCallsRecorder
{
    /**
     * @var list<class-string>
     */
    public array $listen = [
        ApiCallFinished::class,
    ];

    public function record(ApiCallFinished $call): void
    {
        Pulse::record('provider_call', $call->client, (int) round($call->milliseconds))->avg()->max()->count();

        if ($call->failed) {
            Pulse::record('provider_call_failure', $call->client)->count();
        }

        if ($call->rateLimited()) {
            Pulse::record('provider_call_rate_limited', $call->client)->count();
        }

        if ($call->unreachable()) {
            Pulse::record('provider_call_unreachable', $call->client)->count();
        }
    }
}
