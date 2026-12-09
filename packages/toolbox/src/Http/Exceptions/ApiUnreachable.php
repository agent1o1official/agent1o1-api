<?php

namespace Agent1o1\Toolbox\Http\Exceptions;

use Illuminate\Http\Client\ConnectionException;

/**
 * The API couldn't be reached, or didn't answer in time. A ConnectionException,
 * so code that already catches those keeps working.
 */
class ApiUnreachable extends ConnectionException {}
