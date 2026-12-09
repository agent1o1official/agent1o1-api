<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Twilio, with basic auth: the account SID (stored as `account_sid`) and its
 * auth token. Paths are under the account API's host; Lookups, Verify and
 * Messaging are called by their full URLs. Twilio takes forms, and an error
 * is a `message` with a numeric `code`.
 */
class TwilioClient extends ApiClient
{
    public const string FORM = 'application/x-www-form-urlencoded';

    public function name(): string
    {
        return 'Twilio';
    }

    /**
     * The path of the account API, under the stored account.
     */
    public function accountPath(string $path = ''): string
    {
        return '/2010-04-01/Accounts/'.$this->credentials->value('account_sid').$path;
    }

    protected function baseUrl(): string
    {
        return 'https://api.twilio.com';
    }

    protected function authentication(): Authentication
    {
        return Authentication::basic($this->credentials->value('account_sid'), $this->credentials->token);
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('message') ?? "HTTP {$response->status()}");
            $code = $response->json('code');

            return "{$name} error".($code ? " {$code}" : '').": {$message}.".($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Check the Account SID and Auth Token on the Twilio connection.')
            ->hint(429, 'Twilio is rate limiting the account; try again in a moment.');
    }
}
