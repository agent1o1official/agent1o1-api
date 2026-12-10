<?php

namespace App\Ai\Agents\Assistant;

use Agent1o1\Inference\Prompts\Concerns\HasGivenInstructions;
use Agent1o1\Inference\Prompts\Concerns\SubmitsStructuredOutput;
use App\Ai\Tools\Submissions\SubmitReplyDraftTool;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;

/**
 * Drafts the owner's reply to one email, in their voice, or declines when
 * there's nothing substantive to answer or it isn't confident.
 */
#[MaxSteps(1)]
class ReplyDrafterAgent implements Agent, HasStructuredOutput, HasTools
{
    use HasGivenInstructions, Promptable, SubmitsStructuredOutput;

    protected function submissionTool(): Tool
    {
        return new SubmitReplyDraftTool;
    }
}
