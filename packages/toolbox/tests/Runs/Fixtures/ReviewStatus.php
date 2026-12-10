<?php

namespace Agent1o1\Toolbox\Tests\Runs\Fixtures;

enum ReviewStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}
