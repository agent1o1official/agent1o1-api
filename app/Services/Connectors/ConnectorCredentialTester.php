<?php

namespace App\Services\Connectors;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Integrations\ConnectorException;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Discovery\NodeManifest;
use App\Models\Connectors\ConnectorCredential;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;

/**
 * Checks a connection really works. The connector's integration does the
 * asking (see `ChecksConnectorCredential`), usually who the account belongs
 * to; a connector without its own check is judged on whether a usable
 * access token can be fetched, refreshing it exactly as a run would.
 */
class ConnectorCredentialTester
{
    public function __construct(
        private readonly ConnectorTokens $tokens,
        private readonly NodeManifest $manifest,
    ) {}

    /**
     * Runs the check and records it on the credential, so the result (and
     * whose account it is) outlives the request that asked.
     *
     * @return array{ok: bool, message: string, account: ?string, tested_at: string}
     */
    public function test(ConnectorCredential $credential): array
    {
        $result = $this->check($credential);
        $testedAt = now()->toIso8601String();

        $credential->forceFill([
            'last_tested_at' => $testedAt,
            'last_test_ok' => $result->ok,
            'last_test_message' => Str::limit($result->message, 497),
            'account_label' => $result->account ?? $credential->account_label,
        ])->saveQuietly();

        return [
            'ok' => $result->ok,
            'message' => $result->message,
            'account' => $result->account,
            'tested_at' => $testedAt,
        ];
    }

    private function check(ConnectorCredential $credential): CredentialCheckResult
    {
        $credential->loadMissing('connector');
        $check = new CredentialCheck(
            (array) $credential->data,
            $credential->connector->name ?? 'This app',
            $credential->connector->key ?? '',
            fn (): string => $this->tokens->accessToken($credential, markUsed: false),
        );
        $integration = $this->manifest->integration($credential->connector->key ?? '');

        try {
            if ($integration !== null && is_subclass_of($integration, ChecksConnectorCredential::class)) {
                return $integration::checkCredential($check);
            }

            $check->accessToken();

            return $check->passed("{$check->appName} has a valid access token.");
        } catch (ConnectorException $e) {
            return $check->failed($e->getMessage());
        } catch (ConnectionException) {
            return $check->failed("Couldn't reach {$check->appName}. Try again in a moment.");
        }
    }
}
