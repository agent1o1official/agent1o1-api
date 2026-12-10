<?php

namespace Agent1o1\Agents\Enums;

enum SessionEvaluationStatus: string
{
    case Queued = 'queued';
    case Evaluating = 'evaluating';
    case Completed = 'completed';
    case Failed = 'failed';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Failed], true);
    }
}
