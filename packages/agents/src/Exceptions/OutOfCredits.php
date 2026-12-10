<?php

namespace Agent1o1\Agents\Exceptions;

use Throwable;

/**
 * The workspace has run out of credits. The app's billing exceptions
 * implement it, so agent code can catch them without knowing them.
 */
interface OutOfCredits extends Throwable {}
