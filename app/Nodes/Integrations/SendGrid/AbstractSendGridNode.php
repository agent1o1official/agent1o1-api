<?php

namespace App\Nodes\Integrations\SendGrid;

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
use App\Integrations\SendGrid\SendGridClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the SendGrid
 * node family, on the v3 API. The key goes in a bearer header. Mail send answers
 * 202 with no body (the message id is in a header); marketing writes are queued
 * and answer 202 with a `job_id`, so a node that needs the result reads it back.
 *
 * A marketing contact is found by email, which SendGrid turns into an id.
 */
#[Integration(key: 'sendgrid', name: 'SendGrid')]
abstract class AbstractSendGridNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * The SendGrid client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function sendGridClient(RunContext $run, array $config): SendGridClient
    {
        return SendGridClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Call SendGrid and return the decoded body (null for "no content").
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|null  $body  null values are dropped
     * @param  array<string, mixed>  $query  null values are dropped
     *
     * @throws RuntimeException
     */
    protected function sendgrid(RunContext $run, array $config, string $method, string $path, ?array $body = null, array $query = []): mixed
    {
        $response = $this->sendgridResponse($run, $config, $method, $path, $body, $query);

        $this->assertOk($response);

        return $response->status() === 204 || $response->body() === '' ? null : $response->json();
    }

    /**
     * Call SendGrid and return the response as it is, for a node that reads a
     * header or treats a 404 as an answer.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|null  $body
     * @param  array<string, mixed>  $query
     */
    protected function sendgridResponse(RunContext $run, array $config, string $method, string $path, ?array $body = null, array $query = []): Response
    {
        return $this->sendGridClient($run, $config)->send($method, $path, $query, $body);
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        SendGridClient::check($response);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function withoutNulls(array $values): array
    {
        return array_filter($values, fn (mixed $value): bool => $value !== null);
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
     * Email addresses from a list or comma-separated text; an empty setting is an empty list.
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
     * Text that goes in a header-like place (a subject, a name): one line.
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
     * The id SendGrid keeps a contact under, found by email; null when there is no such contact.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>|null
     */
    protected function findContact(RunContext $run, array $config, string $email): ?array
    {
        $response = $this->sendgridResponse($run, $config, 'POST', '/marketing/contacts/search/emails', ['emails' => [$email]]);

        if ($response->status() === 404) {
            return null;
        }

        $this->assertOk($response);

        $contact = ((array) $response->json('result'))[$email]['contact'] ?? null;

        return is_array($contact) ? $contact : null;
    }

    /**
     * A list or template id: SendGrid's are UUIDs, or `d-` followed by hex for a template.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function identifier(array $config, string $key, string $label): string
    {
        $value = $this->requiredString($config, $key, $label);

        return preg_match('/^[A-Za-z0-9_-]+$/', $value) === 1 ? $value : throw new InvalidArgumentException("{$label} is not a valid id: pick one from the list.");
    }

    /**
     * @param  array<string, mixed>  $contact
     * @return array<string, mixed>
     */
    protected function shapeContact(array $contact): array
    {
        return [
            'id' => $contact['id'] ?? null,
            'email' => $contact['email'] ?? null,
            'first_name' => $contact['first_name'] ?? null,
            'last_name' => $contact['last_name'] ?? null,
            'phone' => $contact['phone_number'] ?? null,
            'city' => $contact['city'] ?? null,
            'state' => $contact['state_province_region'] ?? null,
            'country' => $contact['country'] ?? null,
            'postal_code' => $contact['postal_code'] ?? null,
            'list_ids' => array_values((array) ($contact['list_ids'] ?? [])),
            'custom_fields' => (object) ($contact['custom_fields'] ?? []),
            'created_at' => $contact['created_at'] ?? null,
            'updated_at' => $contact['updated_at'] ?? null,
        ];
    }

    /**
     * A list picker.
     *
     * @return array<string, mixed>
     */
    protected function listField(string $title = 'List'): array
    {
        return Field::dynamic($title, 'sendgrid.lists', 'Pick a marketing list.', 'Newsletter');
    }

    /**
     * Reads the SendGrid account; a key without that scope still works for what it was made for.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = SendGridClient::withToken($check->apiKey())->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/user/account');

        // Only a refusal of the key itself is a failure.
        return $response->status() === 403
            ? $check->passed("Connected to {$check->appName} (the key can't read the account name).")
            : $check->fromResponse($response, $response->json('type'));
    }

    /**
     * The most records a list node of this integration reads.
     */
    /**
     * The most records a list node of this integration reads.
     */
    protected function maxLimit(): int
    {
        return 500;
    }
}
