<?php

namespace Agent1o1\ApiClient\Exceptions;

use RuntimeException;

/**
 * Anything that went wrong talking to an API, other than not reaching it.
 * A RuntimeException, so code that already catches those keeps working.
 */
class ApiException extends RuntimeException {}
