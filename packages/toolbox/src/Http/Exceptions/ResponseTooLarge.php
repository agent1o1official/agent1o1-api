<?php

namespace Agent1o1\Toolbox\Http\Exceptions;

/**
 * A download was bigger than the caller allowed.
 */
class ResponseTooLarge extends ApiException
{
    public function __construct(public readonly int $bytes, public readonly int $maxBytes)
    {
        parent::__construct('The file is too large ('.round($bytes / 1048576, 1).' MB; the limit is '.round($maxBytes / 1048576, 1).' MB).');
    }
}
