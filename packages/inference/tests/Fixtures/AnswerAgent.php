<?php

namespace Agent1o1\Inference\Tests\Fixtures;

use Agent1o1\Inference\Prompts\Concerns\SubmitsStructuredOutput;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;

/**
 * A one-shot agent whose answer is a structured result, the way the app's
 * judges and drafting agents use `SubmitsStructuredOutput`.
 */
#[MaxSteps(1)]
class AnswerAgent implements Agent, HasStructuredOutput, HasTools
{
    use Promptable, SubmitsStructuredOutput;

    public function instructions(): string
    {
        return 'Answer the question.';
    }

    protected function submissionTool(): Tool
    {
        return new SubmitAnswerTool;
    }
}
