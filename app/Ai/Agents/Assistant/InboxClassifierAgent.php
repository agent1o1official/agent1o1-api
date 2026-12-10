<?php

namespace App\Ai\Agents\Assistant;

use Agent1o1\Inference\Prompts\Concerns\HasGivenInstructions;
use Agent1o1\Inference\Prompts\Concerns\SubmitsStructuredOutput;
use App\Ai\Tools\Submissions\SubmitInboxLabelsTool;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;

/**
 * Labels one incoming email against the owner's plain-language label
 * definitions, and says whether it wants a reply from the owner.
 */
#[MaxSteps(1)]
class InboxClassifierAgent implements Agent, HasStructuredOutput, HasTools
{
    use HasGivenInstructions, Promptable, SubmitsStructuredOutput;

    protected function submissionTool(): Tool
    {
        return new SubmitInboxLabelsTool;
    }
}
