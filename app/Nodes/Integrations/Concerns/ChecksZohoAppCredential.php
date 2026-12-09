<?php

namespace App\Nodes\Integrations\Concerns;

use App\Services\Connectors\CredentialCheck;
use App\Services\Connectors\CredentialCheckResult;
use App\Services\Connectors\CrmAccessTokens;
use InvalidArgumentException;
use RuntimeException;

/**
 * For the integration classes that implement `ChecksConnectorCredential`.
 */
trait ChecksZohoAppCredential
{
    /**
     * Logs in to a Zoho app (Desk, Books, Projects, Campaigns, Mail, Cliq)
     * with the stored client credentials and makes its cheapest read. Every
     * Zoho app integration shares this check.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $check->apiKey();
        $zohoApp = substr((string) $check->credential->connector?->key, 5);

        try {
            $login = app(CrmAccessTokens::class)->zohoApp($check->data(), $zohoApp);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return $check->failed($e->getMessage());
        }

        [$path, $headers, $query] = match ($zohoApp) {
            'desk' => ['/organizations', ['orgId' => trim($check->value('org_id'))], []],
            'books' => ['/organizations', [], []],
            'projects' => ['/portals', [], []],
            'campaigns' => ['/getmailinglists', [], ['resfmt' => 'JSON', 'range' => 1, 'fromindex' => 1]],
            'mail' => ['/accounts', [], []],
            default => ['/users', [], ['limit' => 1]],
        };

        $response = $check->http()->withHeaders(['Authorization' => 'Zoho-oauthtoken '.$login['token'], ...$headers])->get($login['base'].$path, $query);

        return $check->fromResponse($response, null);
    }
}
