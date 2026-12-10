<?php

namespace Agent1o1\Workflows\Events;

use Agent1o1\Workflows\Models\Run;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RunFailed
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Run $run) {}
}
