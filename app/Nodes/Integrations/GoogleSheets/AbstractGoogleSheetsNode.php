<?php

namespace App\Nodes\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleSheets\GoogleSheetsClient;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use RuntimeException;

/**
 * Shared request/error-handling for the Google Sheets node family. Resolves
 * the access token via `ResolvesConnectorCredential`: the same
 * workspace-scoped `ConnectorCredential` (`gmail` connector, whose OAuth
 * scopes cover every Google product node) used by `AbstractGmailNode`.
 */
#[Integration(key: 'google_sheets', name: 'Google Sheets')]
abstract class AbstractGoogleSheetsNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * `/spreadsheets/{id}/values/{range}` with both segments URL-encoded: a
     * tab name may hold spaces, quotes or `#` (`'Q1 Sales'!A1:B2`). `!` and
     * `:` are left readable; Sheets accepts them either way.
     *
     * @param  array<string, mixed>  $config
     */
    protected function valuesPath(array $config): string
    {
        $range = str_replace(['%21', '%3A'], ['!', ':'], rawurlencode((string) $config['range']));

        return '/spreadsheets/'.rawurlencode((string) $config['spreadsheet_id'])."/values/{$range}";
    }

    /**
     * `/spreadsheets/{id}` with the ID URL-encoded.
     *
     * @param  array<string, mixed>  $config
     */
    protected function spreadsheetPath(array $config): string
    {
        return '/spreadsheets/'.rawurlencode((string) $config['spreadsheet_id']);
    }

    /**
     * The numeric ID of a tab, given its name or the A1 range the sheet
     * dropdown produces (`'Q1 Sales'!A1:B2`, `Sheet1`).
     *
     * @param  array<string, mixed>  $config
     *
     * @throws RuntimeException when the spreadsheet has no such tab
     */
    protected function sheetIdFor(RunContext $run, array $config, string $tab): int
    {
        $name = self::tabName($tab);
        $spreadsheet = $this->get($run, $this->spreadsheetPath($config), $config, [
            'fields' => 'sheets.properties(sheetId,title)',
        ]);

        foreach ((array) ($spreadsheet['sheets'] ?? []) as $sheet) {
            if (($sheet['properties']['title'] ?? null) === $name) {
                return (int) $sheet['properties']['sheetId'];
            }
        }

        throw new RuntimeException("Google Sheets: the spreadsheet has no tab named \"{$name}\".");
    }

    /**
     * The tab name inside an A1 range: the part before `!`, without the
     * quotes Sheets puts around names with spaces (and with `''` read as `'`).
     */
    public static function tabName(string $range): string
    {
        $tab = str_contains($range, '!') ? substr($range, 0, (int) strrpos($range, '!')) : $range;

        if (strlen($tab) >= 2 && $tab[0] === "'" && str_ends_with($tab, "'")) {
            return str_replace("''", "'", substr($tab, 1, -1));
        }

        return $tab;
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function get(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'get', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function post(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'post', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function put(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'put', $endpoint, $config, $params);
    }

    /**
     * The GoogleSheets client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function googleSheetsClient(RunContext $run, array $config): GoogleSheetsClient
    {
        return GoogleSheetsClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Failures are worded by the client, naming the endpoint.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(RunContext $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->googleSheetsClient($run, $config);

        // Some endpoints (clear) require a body-less POST: `[]` would be refused.
        return match ($method) {
            'get' => $client->get($endpoint, $params),
            'put' => $client->put($endpoint, $params),
            default => $params === []
                ? $client->request('POST', $endpoint, headers: ['Content-Type' => 'application/json'])
                : $client->post($endpoint, $params),
        };
    }
}
