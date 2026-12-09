<?php

namespace Agent1o1\Toolbox\Integrations\Web;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * Fetches a URL that is no one provider's API, such as a link a person gave
 * or a file on a CDN: a full URL, no account and no Accept header, so the
 * server sends the file as it is.
 */
class LinkClient extends ApiClient
{
    public function name(): string
    {
        return 'The link';
    }

    protected function baseUrl(): string
    {
        return '';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function acceptsJson(): bool
    {
        return false;
    }
}
