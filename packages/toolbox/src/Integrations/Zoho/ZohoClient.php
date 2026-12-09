<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * A Zoho app's API, with an access token from the stored client credentials
 * (`Zoho-oauthtoken`) and the app's address in the account's data center
 * (stored as `base`). Every app words an error the same way, from its own
 * fields: the message, cut to 400 characters, and a code when it has one.
 */
abstract class ZohoClient extends ApiClient
{
    /**
     * Where the reconnect hint says the token falls short.
     */
    protected function scopeHint(): string
    {
        return "the token was refused or lacks the {$this->appName()} scopes";
    }

    /**
     * The app's own name, e.g. "Desk".
     */
    protected function appName(): string
    {
        return substr($this->name(), strlen('Zoho '));
    }

    /**
     * The API's message for a failed response, if it gave one.
     */
    protected function messageOf(Response $response): mixed
    {
        return $response->json('message');
    }

    /**
     * The API's error code for a failed response, if it gave one.
     */
    protected function codeOf(Response $response): mixed
    {
        return null;
    }

    protected function baseUrl(): string
    {
        return $this->credentials->value('base');
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('Authorization', 'Zoho-oauthtoken '.$this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($this->messageOf($response) ?? "HTTP {$response->status()}");
            $code = $this->codeOf($response);

            return "{$name} error: ".mb_substr($message, 0, 400).($code ? " ({$code})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, "Reconnect {$this->name()}: {$this->scopeHint()}.")
            ->hint(403, "The {$this->name()} user is not allowed to do that.")
            ->hint(429, "{$this->name()} is rate limiting the account; try again in a moment.");
    }

    /**
     * An empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
