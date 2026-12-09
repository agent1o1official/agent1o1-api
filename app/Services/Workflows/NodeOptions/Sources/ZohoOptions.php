<?php

namespace App\Services\Workflows\NodeOptions\Sources;

use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Integrations\ConnectorException;
use App\Integrations\Zoho\ZohoCrmClient;
use App\Services\Workflows\NodeOptions\NodeOption;
use App\Services\Workflows\NodeOptions\NodeOptionsPage;
use App\Services\Workflows\NodeOptions\NodeOptionsQuery;
use InvalidArgumentException;
use RuntimeException;

/**
 * The modules you can create records in, and the active users. Zoho's login is a
 * client id, secret and refresh token traded for a short-lived access token (kept
 * for the hour) that is used at the data center's own address. It can't search, so a
 * search filters what came back.
 */
class ZohoOptions extends HttpOptionsSource
{
    public function sources(): array
    {
        return ['zoho.modules', 'zoho.users'];
    }

    protected function appName(): string
    {
        return 'Zoho CRM';
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {

        if ($source === 'zoho.users') {
            $users = collect($this->callClient($this->client($query), '/users', ['type' => 'ActiveUsers'])['users'] ?? [])
                ->filter(fn (mixed $user): bool => is_array($user) && isset($user['id']) && $query->matches((string) ($user['full_name'] ?? ''), (string) ($user['email'] ?? '')));

            return new NodeOptionsPage($users->map(fn (array $user): NodeOption => new NodeOption((string) $user['id'], (string) ($user['full_name'] ?? $user['id']), $user['email'] ?? null)));
        }

        $modules = collect($this->callClient($this->client($query), '/settings/modules')['modules'] ?? [])
            ->filter(fn (mixed $module): bool => is_array($module) && isset($module['api_name']) && ($module['api_supported'] ?? false) && ($module['creatable'] ?? false) && $query->matches((string) $module['api_name'], (string) ($module['plural_label'] ?? '')));

        return new NodeOptionsPage($modules->map(fn (array $module): NodeOption => new NodeOption((string) $module['api_name'], (string) ($module['plural_label'] ?? $module['api_name']), ($module['generated_type'] ?? 'default') === 'custom' ? 'Custom' : null)));
    }

    /**
     * @throws ConnectorException
     */
    private function client(NodeOptionsQuery $query): ZohoCrmClient
    {
        $login = $this->login($query);

        return ZohoCrmClient::withToken($login['token'], ['base' => $login['api']]);
    }

    /**
     * @return array{token: string, api: string}
     *
     * @throws ConnectorException
     */
    private function login(NodeOptionsQuery $query): array
    {
        try {
            return app(CrmAccessTokens::class)->zoho($query->credentialData);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw new ConnectorException($exception->getMessage());
        }
    }
}
