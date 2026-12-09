<?php

namespace Agent1o1\Toolbox\Http\Exceptions;

use Illuminate\Http\Client\Response;

/**
 * The API answered, with an error. The message is the client's own wording
 * (see `ErrorFormat`); the response is kept for callers that word it their way.
 */
class ApiRequestFailed extends ApiException
{
    public function __construct(string $message, public readonly Response $response)
    {
        parent::__construct($message, $response->status());
    }

    public function status(): int
    {
        return $this->response->status();
    }
}
