<?php

namespace Agent1o1\Workflows\Exceptions;

use RuntimeException;

/**
 * The queue job driving a workflow step stopped before it finished: its
 * worker was killed (out of memory, a server restart, a deploy that ran out
 * of stop time) or ran past its timeout. The queue then hands the job back
 * and fails it, and `LostJobRecovery` settles what it left behind with
 * this as the step's error.
 */
class WorkflowJobLostException extends RuntimeException
{
    public static function step(): self
    {
        return new self('This step stopped before it finished: the server running it was interrupted or the step ran too long.');
    }

    public static function run(): self
    {
        return new self('This run stopped unexpectedly and could not be resumed.');
    }
}
