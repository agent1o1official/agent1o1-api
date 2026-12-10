<?php

namespace Agent1o1\Agents\Exceptions;

use Throwable;

/**
 * The workspace may not start paid work right now: out of credits, over a
 * cost limit, or blocked. The app's billing exceptions implement it, so
 * agent code can catch them without knowing them.
 */
interface UsageBlocked extends Throwable {}
