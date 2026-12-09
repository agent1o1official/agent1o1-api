<?php

namespace App\Nodes\Integrations\Resend;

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
use App\Integrations\Resend\ResendClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the Resend
 * node family. The key goes in a bearer header; lists page by cursor (`after` the
 * last id, `has_more`). A contact is found by its id or its email, which Resend
 * accepts in the same place.
 */
#[Integration(key: 'resend', name: 'Resend')]
abstract class AbstractResendNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * The Resend client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function resendClient(RunContext $run, array $config): ResendClient
    {
        return ResendClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Call Resend and return the decoded body (null for "no content").
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|list<mixed>|null  $body  null values are dropped from an object
     * @param  array<string, mixed>  $query  null values are dropped
     * @param  array<string, string>  $headers
     *
     * @throws RuntimeException
     */
    protected function resend(RunContext $run, array $config, string $method, string $path, ?array $body = null, array $query = [], array $headers = []): mixed
    {
        $response = $this->resendClient($run, $config)->send($method, $path, $query, $body, $headers);

        $this->assertOk($response);

        return $response->status() === 204 || $response->body() === '' ? null : $response->json();
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        ResendClient::check($response);
    }

    /**
     * Read a collection page by page, newest first, until `$limit` records are in.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    protected function listAll(RunContext $run, array $config, string $path, array $query, int $limit): array
    {
        $records = [];

        do {
            $page = (array) $this->resend($run, $config, 'GET', $path, query: [...$query, 'limit' => min(100, $limit - count($records)), 'after' => $records === [] ? null : end($records)['id'] ?? null]);
            $items = array_values(array_filter((array) ($page['data'] ?? []), 'is_array'));
            array_push($records, ...$items);
        } while (($page['has_more'] ?? false) && $items !== [] && count($records) < $limit);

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
     * "Name <address>" (or the bare address) for a From setting; the name is kept to one line without brackets or quotes.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function sender(array $config): string
    {
        $address = $this->email($config, 'sender_email');
        $name = $this->oneLine(preg_replace('/[<>"]+/', ' ', (string) ($config['sender_name'] ?? '')));

        return $name === '' ? $address : "{$name} <{$address}>";
    }

    /**
     * An id or email placed in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function pathPart(array $config, string $key, string $label): string
    {
        return rawurlencode($this->requiredString($config, $key, $label));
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
     * @param  array<string, mixed>  $email
     * @return array<string, mixed>
     */
    protected function shapeEmail(array $email): array
    {
        return [
            'id' => $email['id'] ?? null,
            'from' => $email['from'] ?? null,
            'to' => array_values((array) ($email['to'] ?? [])),
            'subject' => $email['subject'] ?? null,
            'status' => $email['last_event'] ?? null,
            'created_at' => $email['created_at'] ?? null,
            'scheduled_at' => $email['scheduled_at'] ?? null,
        ];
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
            'unsubscribed' => (bool) ($contact['unsubscribed'] ?? false),
            'created_at' => $contact['created_at'] ?? null,
        ];
    }

    /**
     * An audience picker.
     *
     * @return array<string, mixed>
     */
    protected function audienceField(string $title = 'Audience'): array
    {
        return Field::dynamic($title, 'resend.audiences', 'Pick an audience.', 'General');
    }

    /**
     * Lists Resend domains; a sending-only key is refused that, which still proves it is real.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = ResendClient::withToken($check->apiKey())->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/domains');

        return $response->status() === 401 && $response->json('name') === 'restricted_api_key'
            ? $check->passed("Connected to {$check->appName} (a sending-only key).")
            : $check->fromResponse($response, null);
    }
}
