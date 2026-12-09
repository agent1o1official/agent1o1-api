<?php

namespace App\Nodes\Integrations\Salesforce;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeConfig;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Salesforce\SalesforceClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the Salesforce
 * node family, on the REST API. The connection holds the org's My Domain and an
 * External Client App's key and secret; a session token is asked for with those
 * (client-credentials flow, see `CrmAccessTokens`) and used against the instance
 * Salesforce names. Records are `sObjects` named by API name (`Lead`,
 * `Invoice__c`), found by an 15 or 18 character id, or by SOQL, which pages with a
 * `nextRecordsUrl`.
 */
#[Integration(key: 'salesforce', name: 'Salesforce')]
abstract class AbstractSalesforceNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    protected const string VERSION = SalesforceClient::VERSION;

    /**
     * For each typed object: the fields read by default.
     *
     * @var array<string, list<string>>
     */
    protected const array OBJECTS = [
        'Lead' => ['Id', 'FirstName', 'LastName', 'Company', 'Email', 'Phone', 'Status', 'LeadSource', 'OwnerId', 'CreatedDate', 'SystemModstamp'],
        'Contact' => ['Id', 'FirstName', 'LastName', 'Email', 'Phone', 'Title', 'AccountId', 'OwnerId', 'CreatedDate', 'SystemModstamp'],
        'Account' => ['Id', 'Name', 'Website', 'Industry', 'Phone', 'Type', 'OwnerId', 'CreatedDate', 'SystemModstamp'],
        'Opportunity' => ['Id', 'Name', 'Amount', 'StageName', 'CloseDate', 'AccountId', 'IsClosed', 'IsWon', 'OwnerId', 'CreatedDate', 'SystemModstamp'],
        'Case' => ['Id', 'CaseNumber', 'Subject', 'Status', 'Priority', 'ContactId', 'AccountId', 'OwnerId', 'CreatedDate', 'SystemModstamp'],
        'Task' => ['Id', 'Subject', 'Status', 'Priority', 'ActivityDate', 'WhoId', 'WhatId', 'OwnerId', 'CreatedDate', 'SystemModstamp'],
    ];

    /**
     * Call Salesforce and return the decoded body (an empty array for "no content").
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query  null values are dropped
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    protected function salesforce(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): array
    {
        $response = $this->salesforceResponse($run, $config, $method, $path, $query, $body);

        $this->assertOk($response);

        return (array) ($response->json() ?? []);
    }

    /**
     * Call Salesforce and return the response as it is, for a node that treats a 404 as an answer.
     * `$path` is under `/services/data/{version}`, or a full `/services/…` path from a paging link.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    protected function salesforceResponse(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): Response
    {
        return $this->salesforceClient($run, $config)->send($method, $path, $query, $body);
    }

    /**
     * The client for the step's org, logged in with its stored client credentials.
     *
     * @param  array<string, mixed>  $config
     */
    protected function salesforceClient(RunContext $run, array $config): SalesforceClient
    {
        $login = app(CrmAccessTokens::class)->salesforce($this->resolveCredentialData($run, $config));

        return SalesforceClient::withToken($login['token'], ['instance' => $login['instance']]);
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        SalesforceClient::check($response);
    }

    /**
     * Run a SOQL query and read pages until `$limit` records are in.
     *
     * @param  array<string, mixed>  $config
     * @return list<array<string, mixed>>
     */
    protected function query(RunContext $run, array $config, string $soql, int $limit): array
    {
        $records = [];
        $page = $this->salesforce($run, $config, 'GET', '/query', ['q' => $soql]);

        while (true) {
            array_push($records, ...array_values(array_filter((array) ($page['records'] ?? []), 'is_array')));
            $next = (string) ($page['nextRecordsUrl'] ?? '');

            if ($next === '' || count($records) >= $limit || ! str_starts_with($next, '/services/data/')) {
                break;
            }

            $page = $this->salesforce($run, $config, 'GET', $next);
        }

        return array_slice($records, 0, $limit);
    }

    /**
     * An sObject API name (`Lead`, `Invoice__c`), checked so it can sit in a URL or a query.
     *
     * @throws InvalidArgumentException
     */
    protected function apiName(string $name, string $label = 'The object'): string
    {
        $name = trim($name);

        return preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name) === 1 ? $name : throw new InvalidArgumentException("{$label} must be an API name such as Lead or Invoice__c.");
    }

    /**
     * A record id (15 or 18 letters and digits), checked.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function recordId(array $config, string $key = 'record_id'): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException('The record is required.');
        }

        return preg_match('/^[A-Za-z0-9]{15}([A-Za-z0-9]{3})?$/', $value) === 1 ? $value : throw new InvalidArgumentException('The record is not a Salesforce id (15 or 18 letters and digits).');
    }

    /**
     * A value placed in SOQL as text: quoted, with quotes and backslashes escaped.
     */
    protected function soqlText(string $value): string
    {
        return "'".str_replace(['\\', "'", "\r", "\n"], ['\\\\', "\\'", ' ', ' '], $value)."'";
    }

    /**
     * The field list of a query: the defaults for a typed object, then more names, each checked.
     *
     * @param  array<string, mixed>  $config
     * @param  list<string>  $defaults
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    protected function selectFields(array $config, array $defaults): array
    {
        $extra = $config['read_fields'] ?? [];
        $extra = array_map(fn (mixed $name): string => $this->apiName((string) $name, 'A field'), array_filter(is_array($extra) ? $extra : explode(',', (string) $extra), fn (mixed $name): bool => trim((string) $name) !== ''));

        return array_values(array_unique([...$defaults, ...$extra]));
    }

    /**
     * The fields to write: the node's own settings, then the JSON map for the rest.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, string>  $named  setting key => Salesforce field
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    protected function writeFields(array $config, array $named): array
    {
        $extra = $config['fields'] ?? null;
        $extra = is_string($extra) ? (trim($extra) === '' ? [] : json_decode($extra, true)) : (array) $extra;

        if (! is_array($extra) || ($extra !== [] && array_is_list($extra))) {
            throw new InvalidArgumentException('The other fields must be a JSON object, e.g. {"Industry": "Retail"}.');
        }

        $fields = [];

        foreach ($extra as $name => $value) {
            $fields[$this->apiName((string) $name, 'A field')] = $value;
        }

        foreach ($named as $key => $field) {
            if (filled($config[$key] ?? null)) {
                $fields[$field] = is_numeric($config[$key]) && in_array($field, ['Amount', 'Probability', 'AnnualRevenue', 'NumberOfEmployees'], true) ? $config[$key] + 0 : $config[$key];
            }
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    protected function shapeRecord(array $record): array
    {
        $type = data_get($record, 'attributes.type');
        $fields = $record;
        unset($fields['attributes']);

        return ['id' => $record['Id'] ?? $record['id'] ?? null, 'object' => $type, 'fields' => (object) $fields, 'created_at' => $record['CreatedDate'] ?? null, 'updated_at' => $record['SystemModstamp'] ?? $record['LastModifiedDate'] ?? null];
    }

    /**
     * @return array<string, mixed>
     */
    protected function ownerField(string $title = 'Owner'): array
    {
        return Field::advanced(Field::dynamic($title, 'salesforce.users', 'The Salesforce user who owns it. Empty is the run-as user.', 'Ada Lovelace'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function extraFieldsField(): array
    {
        return Field::advanced(Field::json('Other fields (JSON)', 'Any field by its API name, e.g. {"Industry": "Retail", "Region__c": "EMEA"}.'));
    }

    /**
     * Logs in with the stored client credentials and reads the org's limits.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $check->apiKey();

        try {
            $login = app(CrmAccessTokens::class)->salesforce($check->data());
        } catch (InvalidArgumentException|RuntimeException $e) {
            return $check->failed($e->getMessage());
        }

        $response = SalesforceClient::withToken($login['token'], ['instance' => $login['instance']])
            ->withTimeout(CredentialCheck::TIMEOUT_SECONDS)
            ->send('GET', '/limits');

        return $check->fromResponse($response, parse_url($login['instance'], PHP_URL_HOST) ?: null);
    }

    /**
     * The most records a list node of this integration reads.
     */
    /**
     * The most records a list node of this integration reads.
     */
    protected function maxLimit(): int
    {
        return 2000;
    }
}
