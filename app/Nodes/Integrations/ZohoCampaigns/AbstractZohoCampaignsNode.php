<?php

namespace App\Nodes\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeConfig;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\ZohoCampaigns\ZohoCampaignsClient;
use App\Nodes\Integrations\Concerns\ChecksZohoAppCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the Zoho
 * Campaigns node family. Campaigns shares the Zoho login of the other Zoho apps (see
 * `CrmAccessTokens`) and is called at the data center's `campaigns` address on its
 * v1.1 API: every call asks for JSON (`resfmt`), writes are form posts, a list pages
 * with `fromindex` (from 1) and `range`, and an error can arrive with a 200 status
 * and `"status": "error"`. Lists and campaigns are named by a key (a long hex string).
 */
#[Integration(key: 'zoho_campaigns', name: 'Zoho Campaigns')]
abstract class AbstractZohoCampaignsNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksZohoAppCredential;
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * Call Zoho Campaigns and return the decoded body.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params  query for a GET, form fields for a POST; null values are dropped
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    protected function campaigns(RunContext $run, array $config, string $method, string $path, array $params = []): array
    {
        $login = app(CrmAccessTokens::class)->zohoApp($this->resolveCredentialData($run, $config), 'campaigns');
        $params = array_filter([...$params, 'resfmt' => 'JSON'], fn (mixed $value): bool => $value !== null);
        $client = ZohoCampaignsClient::withToken($login['token'], ['base' => $login['base']]);

        $response = strtoupper($method) === 'GET'
            ? $client->send('GET', '/'.$path, $params)
            : $client->send('POST', '/'.$path, body: $params);

        $this->assertOk($response);

        return (array) ($response->json() ?? []);
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        ZohoCampaignsClient::check($response);
    }

    /**
     * Read a list page by page until `$limit` records are in.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return list<array<string, mixed>>
     */
    protected function listAll(RunContext $run, array $config, string $path, string $key, array $params, int $limit): array
    {
        $records = [];

        do {
            $want = min(200, $limit - count($records));
            $rows = array_values(array_filter((array) ($this->campaigns($run, $config, 'GET', $path, [...$params, 'fromindex' => count($records) + 1, 'range' => $want])[$key] ?? []), 'is_array'));
            array_push($records, ...$rows);
        } while (count($rows) === $want && count($records) < $limit);

        return array_slice($records, 0, $limit);
    }

    /**
     * A list or campaign key from a setting, checked so it can go in a query.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function key(array $config, string $key, string $label): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException("{$label} is required.");
        }

        return preg_match('/^[A-Za-z0-9]{10,80}$/', $value) === 1 ? $value : throw new InvalidArgumentException("{$label} must be a Zoho Campaigns key (letters and digits).");
    }

    /**
     * A checked email address.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function email(array $config, string $key = 'email'): string
    {
        $email = strtolower(trim((string) ($config[$key] ?? '')));

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : throw new InvalidArgumentException($email === '' ? 'The email address is required.' : "\"{$email}\" is not an email address.");
    }

    /**
     * @param  array<string, mixed>  $list
     * @return array<string, mixed>
     */
    protected function shapeList(array $list): array
    {
        return ['key' => $list['listkey'] ?? null, 'name' => $list['listname'] ?? null, 'subscribers' => isset($list['noofcontacts']) ? (int) $list['noofcontacts'] : null, 'created_at' => $list['created_time'] ?? null];
    }

    /**
     * @param  array<string, mixed>  $subscriber
     * @return array<string, mixed>
     */
    protected function shapeSubscriber(array $subscriber, ?string $listKey = null): array
    {
        $email = strtolower((string) ($subscriber['contact_email'] ?? $subscriber['Contact Email'] ?? ''));

        return ['id' => ($listKey !== null ? $listKey.':' : '').$email, 'email' => $email !== '' ? $email : null, 'first_name' => $subscriber['firstname'] ?? $subscriber['First Name'] ?? null, 'last_name' => $subscriber['lastname'] ?? $subscriber['Last Name'] ?? null, 'company' => $subscriber['companyname'] ?? null, 'status' => $subscriber['status'] ?? null, 'list_key' => $listKey, 'added_at' => $subscriber['added_time'] ?? null];
    }

    /**
     * @param  array<string, mixed>  $campaign
     * @return array<string, mixed>
     */
    protected function shapeCampaign(array $campaign): array
    {
        return ['id' => $campaign['campaign_key'] ?? null, 'name' => $campaign['campaign_name'] ?? null, 'subject' => $campaign['subject'] ?? null, 'status' => $campaign['campaign_status'] ?? null, 'sent_at' => $campaign['sent_time'] ?? null, 'created_at' => $campaign['created_time'] ?? null, 'url' => $campaign['campaign_preview_url'] ?? null];
    }

    /**
     * @return array<string, mixed>
     */
    protected function listField(string $title = 'Mailing list'): array
    {
        return Field::dynamic($title, 'zoho_campaigns.lists', null, 'Newsletter');
    }
}
