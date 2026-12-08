<?php

namespace App\Services\SuperAdmin\System\Checks;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Asks the Reverb server's own health endpoint (`GET /up`) whether it is
 * serving, if broadcasting is set up to use it. The URL is an internal one
 * (`reverb.servers.reverb.health_url`), not the public REVERB_HOST: that
 * points at the proxy in front of Reverb, on another port.
 */
class ReverbCheck implements HealthCheck
{
    private const TIMEOUT_SECONDS = 2;

    public function name(): string
    {
        return 'reverb';
    }

    public function run(): array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return ['status' => self::SKIPPED, 'message' => 'Broadcasting does not use Reverb.'];
        }

        $url = (string) config('reverb.servers.reverb.health_url');

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->connectTimeout(self::TIMEOUT_SECONDS)->get($url);
        } catch (Throwable $e) {
            return ['status' => self::DOWN, 'message' => "Reverb did not answer at {$url}.", 'details' => ['url' => $url, 'error' => $e->getMessage()]];
        }

        if (! $response->successful()) {
            return ['status' => self::DOWN, 'message' => "Reverb answered {$response->status()} at {$url}.", 'details' => ['url' => $url, 'status' => $response->status()]];
        }

        return ['status' => self::HEALTHY, 'message' => 'Reverb is serving.', 'details' => ['url' => $url, 'status' => $response->status()]];
    }
}
