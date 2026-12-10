<?php

namespace App\Ai\Agents\Assistant;

use Agent1o1\Inference\Prompts\Concerns\HasGivenInstructions;
use Agent1o1\Inference\Prompts\Concerns\SubmitsStructuredOutput;
use App\Ai\Tools\Submissions\SubmitBriefingTool;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;

/**
 * Writes the Daily report from what the collectors read: a two-sentence
 * summary, a catch-up with every fact attributed to its app, and the few
 * Situations that are real work the owner owns.
 */
#[MaxSteps(1)]
class BriefingWriterAgent implements Agent, HasStructuredOutput, HasTools
{
    use HasGivenInstructions, Promptable, SubmitsStructuredOutput;

    protected function submissionTool(): Tool
    {
        return new SubmitBriefingTool;
    }
}
