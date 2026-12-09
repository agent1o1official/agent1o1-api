<?php

namespace Agent1o1\Toolbox\Http;

use Illuminate\Http\Client\PendingRequest;

/**
 * How a request body is encoded.
 */
enum BodyFormat
{
    case Json;
    case Form;
    case Multipart;

    /**
     * The Guzzle option the body is sent under.
     */
    public function option(): string
    {
        return match ($this) {
            self::Json => 'json',
            self::Form => 'form_params',
            self::Multipart => 'multipart',
        };
    }

    public function apply(PendingRequest $request): PendingRequest
    {
        return match ($this) {
            self::Json => $request,
            self::Form => $request->asForm(),
            self::Multipart => $request->asMultipart(),
        };
    }
}
