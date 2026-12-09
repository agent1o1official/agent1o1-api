<?php

namespace Agent1o1\Toolbox\Tests\Http\Fixtures;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;
use Illuminate\Http\Client\Response;

/**
 * An API that logs in with basic auth, takes form bodies, needs a region
 * from the stored fields and reports some errors with HTTP 200.
 */
class FormClient extends ApiClient
{
    public function name(): string
    {
        return 'Form';
    }

    protected function baseUrl(): string
    {
        return $this->credentials->value('region') === 'eu' ? 'https://eu.form.test' : 'https://form.test';
    }

    protected function authentication(): Authentication
    {
        return Authentication::basic('account', $this->credentials->token);
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    protected function isFailure(Response $response): bool
    {
        return parent::isFailure($response) || $response->json('ok') === false;
    }
}
