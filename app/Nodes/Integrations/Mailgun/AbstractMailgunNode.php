<?php

namespace App\Nodes\Integrations\Mailgun;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeConfig;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Mailgun\MailgunClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the Mailgun
 * node family. The private key is the password of basic auth (user `api`). The
 * connection holds the key, the sending domain and the region (US or EU, which
 * are different hosts); a node can name another domain of the account.
 *
 * Mailgun reads forms, not JSON, and wants a repeated field (`to`, `o:tag`,
 * `event`) sent once per value, which PHP's own encoding does not do.
 */
#[Integration(key: 'mailgun', name: 'Mailgun')]
abstract class AbstractMailgunNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * Call Mailgun for the account's domain and return the decoded body (null for "no content").
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|null  $form  fields sent as a form; a list value is sent once per item; null values are dropped
     * @param  array<string, mixed>  $query  same encoding
     *
     * @throws RuntimeException
     */
    protected function mailgun(RunContext $run, array $config, string $method, string $path, ?array $form = null, array $query = []): mixed
    {
        $response = $this->mailgunResponse($run, $config, $method, $path, $form, $query);

        $this->assertOk($response);

        return $response->status() === 204 || $response->body() === '' ? null : $response->json();
    }

    /**
     * Call Mailgun and return the response as it is, for a node that treats a 404 as an answer.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|null  $form
     * @param  array<string, mixed>  $query
     */
    protected function mailgunResponse(RunContext $run, array $config, string $method, string $path, ?array $form = null, array $query = []): Response
    {
        return $this->mailgunClient($run, $config)->sendForm($method, $path, $form, $query);
    }

    /**
     * Follow a paging link Mailgun gave (`paging.next`) and return the decoded body.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws RuntimeException
     */
    protected function mailgunUrl(RunContext $run, array $config, string $url): mixed
    {
        [$key, , $host] = $this->login($run, $config);

        // Only ever follow a link on the host we are already talking to.
        if (parse_url($url, PHP_URL_HOST) !== $host) {
            throw new RuntimeException('Mailgun sent a paging link to an unexpected address.');
        }

        $response = MailgunClient::withToken($key, ['region' => $this->region($run, $config)])->send('GET', $url);

        $this->assertOk($response);

        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function mailgunClient(RunContext $run, array $config): MailgunClient
    {
        [$key] = $this->login($run, $config);

        return MailgunClient::withToken($key, ['region' => $this->region($run, $config)]);
    }

    /**
     * The region of the step's account, from its API host.
     *
     * @param  array<string, mixed>  $config
     */
    private function region(RunContext $run, array $config): string
    {
        return $this->login($run, $config)[2] === 'api.eu.mailgun.net' ? 'eu' : 'us';
    }

    /**
     * The key, the sending domain and the API host for the step.
     *
     * @param  array<string, mixed>  $config
     * @return array{0: string, 1: string, 2: string}
     *
     * @throws InvalidArgumentException
     */
    protected function login(RunContext $run, array $config): array
    {
        try {
            $data = $this->resolveCredentialData($run, $config);
        } catch (RuntimeException $exception) {
            // A raw key in the step needs no connection; the domain then comes from the step too.
            if (trim((string) ($config['access_token'] ?? '')) === '') {
                throw $exception;
            }

            $data = [];
        }

        $key = trim((string) ($config['access_token'] ?? $data['api_key'] ?? ''));
        $domain = strtolower(trim((string) (($config['domain'] ?? '') !== '' ? $config['domain'] : ($data['domain'] ?? ''))));

        if ($key === '') {
            throw new InvalidArgumentException('Connect Mailgun: its API key is missing.');
        }

        return [$key, $domain, MailgunClient::hostFor((string) ($data['region'] ?? ''))];
    }

    /**
     * The sending domain, checked so it can sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function domain(RunContext $run, array $config): string
    {
        $domain = $this->login($run, $config)[1];

        return preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $domain) === 1 ? $domain : throw new InvalidArgumentException('Add the sending domain (like mg.example.com) to the Mailgun connection.');
    }

    /**
     * Form encoding that sends a list value once per item and drops nulls.
     *
     * @param  array<string, mixed>  $fields
     */
    protected function encode(array $fields): string
    {
        return MailgunClient::form($fields);
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        MailgunClient::check($response);
    }

    /**
     * Read a collection by following `paging.next` until `$limit` items are in.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    protected function listAll(RunContext $run, array $config, string $path, array $query, int $limit, int $pageSize = 100, string $key = 'items'): array
    {
        $records = [];
        $page = (array) $this->mailgun($run, $config, 'GET', $path, query: [...$query, 'limit' => min($pageSize, $limit)]);

        while (true) {
            $items = array_values(array_filter((array) ($page[$key] ?? []), 'is_array'));
            array_push($records, ...$items);
            $next = (string) data_get($page, 'paging.next', '');

            if ($items === [] || $next === '' || count($records) >= $limit) {
                break;
            }

            $page = (array) $this->mailgunUrl($run, $config, $next);
        }

        return array_slice($records, 0, $limit);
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

        if ($email === '') {
            throw new InvalidArgumentException('The email address is required.');
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : throw new InvalidArgumentException("\"{$email}\" is not an email address.");
    }

    /**
     * Email addresses from a list or text; an empty setting is an empty list.
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    protected function emails(array $config, string $key): array
    {
        $parts = is_array($config[$key] ?? null) ? $config[$key] : preg_split('/[\s,;]+/', (string) ($config[$key] ?? ''));

        return array_values(array_unique(array_map(fn (mixed $email): string => $this->email(['e' => $email], 'e'), array_filter((array) $parts, fn (mixed $email): bool => trim((string) $email) !== ''))));
    }

    /**
     * Text that goes in a subject or header: one line.
     */
    protected function oneLine(mixed $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    /**
     * A JSON setting that may arrive as text from a template.
     *
     * @return array<int|string, mixed>|null
     *
     * @throws InvalidArgumentException
     */
    protected function decoded(mixed $value, string $label): ?array
    {
        if (is_string($value)) {
            if (trim($value) === '') {
                return null;
            }

            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : throw new InvalidArgumentException("{$label} must be valid JSON.");
        }

        return is_array($value) ? $value : null;
    }

    /**
     * A mailing list address in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function listAddress(array $config): string
    {
        return rawurlencode($this->email(['list' => $config['list'] ?? null], 'list'));
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    protected function shapeEvent(array $event): array
    {
        $headers = (array) data_get($event, 'message.headers', []);

        return [
            'id' => $event['id'] ?? null,
            'event' => $event['event'] ?? null,
            'severity' => $event['severity'] ?? null,
            'recipient' => $event['recipient'] ?? null,
            'at' => isset($event['timestamp']) ? Carbon::createFromTimestampUTC((int) floor((float) $event['timestamp']))->toIso8601String() : null,
            'subject' => $headers['subject'] ?? null,
            'from' => $headers['from'] ?? null,
            'message_id' => $headers['message-id'] ?? null,
            'reason' => $event['reason'] ?? null,
            'status_code' => data_get($event, 'delivery-status.code'),
            'status_message' => data_get($event, 'delivery-status.message') ?? data_get($event, 'delivery-status.description'),
            'tags' => array_values((array) ($event['tags'] ?? [])),
            'variables' => (object) ($event['user-variables'] ?? []),
            'url' => $event['url'] ?? null,
            'ip' => $event['ip'] ?? null,
            'client' => data_get($event, 'client-info.client-name'),
            'country' => data_get($event, 'geolocation.country'),
        ];
    }

    /**
     * @param  array<string, mixed>  $member
     * @return array<string, mixed>
     */
    protected function shapeMember(array $member): array
    {
        return [
            'email' => $member['address'] ?? null,
            'name' => $member['name'] ?? null,
            'subscribed' => (bool) ($member['subscribed'] ?? false),
            'vars' => (object) ($member['vars'] ?? []),
        ];
    }

    /**
     * A mailing list picker.
     *
     * @return array<string, mixed>
     */
    protected function listField(string $title = 'Mailing list'): array
    {
        return Field::dynamic($title, 'mailgun.lists', 'Pick a mailing list.', 'news@mg.example.com', allowCustom: true);
    }

    /**
     * Reads the sending domain from Mailgun, in the account's region.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $key = $check->apiKey();
        $domain = strtolower(trim($check->value('domain')));

        if (preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $domain) !== 1) {
            return $check->failed('Enter the sending domain, like mg.example.com.');
        }

        $response = MailgunClient::withToken($key, ['region' => $check->value('region')])
            ->withTimeout(CredentialCheck::TIMEOUT_SECONDS)
            ->send('GET', "/v4/domains/{$domain}");

        return $check->fromResponse($response, $response->json('domain.name'));
    }
}
