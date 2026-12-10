<?php

namespace Agent1o1\Agents\Exceptions;

use Throwable;

/**
 * The workspace's plan has no room for another of something, such as an
 * agent or an active trigger. The app's billing exceptions implement it, so
 * agent code can catch them without knowing them.
 */
interface PlanLimitReached extends Throwable {}
