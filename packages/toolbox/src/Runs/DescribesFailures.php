<?php

namespace Agent1o1\Toolbox\Runs;

use Throwable;

/**
 * Puts an error into words a workspace's members may see, for a run that
 * failed on it. The inference package binds it: most failures are a model's.
 */
interface DescribesFailures
{
    public function describe(Throwable $e): string;
}
