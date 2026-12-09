<?php

namespace App\Integrations\Cloudflare;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;

/**
 * Cloudflare Turnstile's verification endpoint: the site's secret goes in
 * the form with the token to check, so the client sends no credentials.
 */
class TurnstileClient extends ApiClient
{
    public function name(): string
    {
        return 'Cloudflare Turnstile';
    }

    protected function baseUrl(): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    protected function timeout(): int
    {
        return 10;
    }
}
