<?php

namespace Agent1o1\Toolbox\Integrations\Concerns;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Integrations\ZohoBooks\ZohoBooksClient;
use Agent1o1\Toolbox\Integrations\ZohoCampaigns\ZohoCampaignsClient;
use Agent1o1\Toolbox\Integrations\ZohoCliq\ZohoCliqClient;
use Agent1o1\Toolbox\Integrations\ZohoDesk\ZohoDeskClient;
use Agent1o1\Toolbox\Integrations\ZohoMail\ZohoMailClient;
use Agent1o1\Toolbox\Integrations\ZohoProjects\ZohoProjectsClient;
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
        $zohoApp = substr($check->connectorKey, 5);

        try {
            $login = app(CrmAccessTokens::class)->zohoApp($check->data(), $zohoApp);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return $check->failed($e->getMessage());
        }

        $credentials = ['base' => $login['base'], 'org_id' => trim($check->value('org_id'))];
        [$client, $path, $query] = match ($zohoApp) {
            'desk' => [ZohoDeskClient::withToken($login['token'], $credentials), '/organizations', []],
            'books' => [ZohoBooksClient::withToken($login['token'], $credentials), '/organizations', []],
            'projects' => [ZohoProjectsClient::withToken($login['token'], $credentials), $login['base'].'/portals', []],
            'campaigns' => [ZohoCampaignsClient::withToken($login['token'], $credentials), '/getmailinglists', ['resfmt' => 'JSON', 'range' => 1, 'fromindex' => 1]],
            'mail' => [ZohoMailClient::withToken($login['token'], $credentials), '/accounts', []],
            default => [ZohoCliqClient::withToken($login['token'], $credentials), '/users', ['limit' => 1]],
        };

        $response = $client->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', $path, $query);

        return $check->fromResponse($response, null);
    }
}
