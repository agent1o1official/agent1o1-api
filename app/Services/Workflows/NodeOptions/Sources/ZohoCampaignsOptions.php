<?php

namespace App\Services\Workflows\NodeOptions\Sources;

use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Integrations\ConnectorException;
use App\Integrations\ZohoCampaigns\ZohoCampaignsClient;
use App\Services\Workflows\NodeOptions\NodeOption;
use App\Services\Workflows\NodeOptions\NodeOptionsPage;
use App\Services\Workflows\NodeOptions\NodeOptionsQuery;
use InvalidArgumentException;
use RuntimeException;

/**
 * The mailing lists of a Zoho Campaigns account, a page at a time (`fromindex` and
 * `range`). Campaigns can't search them, so a search filters the page.
 */
class ZohoCampaignsOptions extends HttpOptionsSource
{
    private const int PAGE_SIZE = 100;

    public function sources(): array
    {
        return ['zoho_campaigns.lists'];
    }

    protected function appName(): string
    {
        return 'Zoho Campaigns';
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {
        $start = max(1, (int) ($query->cursor ?? 1));
        $body = $this->callClient($this->client($query), '/getmailinglists', ['resfmt' => 'JSON', 'sort' => 'desc', 'fromindex' => $start, 'range' => self::PAGE_SIZE]);

        $rows = array_values(array_filter((array) ($body['list_of_details'] ?? []), fn (mixed $row): bool => is_array($row) && isset($row['listkey'])));
        $lists = collect($rows)->filter(fn (array $row): bool => $query->matches((string) ($row['listname'] ?? '')));

        return new NodeOptionsPage(
            $lists->map(fn (array $row): NodeOption => new NodeOption((string) $row['listkey'], (string) ($row['listname'] ?? $row['listkey']), isset($row['noofcontacts']) ? $row['noofcontacts'].' subscribers' : null)),
            count($rows) === self::PAGE_SIZE ? (string) ($start + self::PAGE_SIZE) : null,
        );
    }

    /**
     * @throws ConnectorException
     */
    private function client(NodeOptionsQuery $query): ZohoCampaignsClient
    {
        $login = $this->login($query);

        return ZohoCampaignsClient::withToken($login['token'], ['base' => $login['base']]);
    }

    /**
     * @return array{token: string, base: string}
     *
     * @throws ConnectorException
     */
    private function login(NodeOptionsQuery $query): array
    {
        try {
            return app(CrmAccessTokens::class)->zohoApp($query->credentialData, 'campaigns');
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw new ConnectorException($exception->getMessage());
        }
    }
}
