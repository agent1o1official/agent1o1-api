<?php

namespace App\Ai\Agents\Assistant;

use Agent1o1\Inference\Prompts\Concerns\SubmitsStructuredOutput;
use App\Ai\Tools\Submissions\SubmitThreadRouteTool;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;

/**
 * Decides whether a text message continues the last SMS conversation or
 * starts a new one, when the gap alone doesn't settle it.
 */
#[MaxSteps(1)]
class ThreadRouterAgent implements Agent, HasStructuredOutput, HasTools
{
    use Promptable, SubmitsStructuredOutput;

    public function instructions(): string
    {
        return 'You route a new text message from a person to their AI assistant. Given the end of their last conversation and the new message, '
            .'answer whether the new message continues that conversation (a follow-up, a reply, a reference to it) or starts a new topic.';
    }

    protected function submissionTool(): Tool
    {
        return new SubmitThreadRouteTool;
    }
}
