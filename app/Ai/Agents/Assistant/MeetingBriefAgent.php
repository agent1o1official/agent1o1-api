<?php

namespace App\Ai\Agents\Assistant;

use Agent1o1\Inference\Prompts\Concerns\HasGivenInstructions;
use Agent1o1\Inference\Prompts\Concerns\SubmitsStructuredOutput;
use App\Ai\Tools\Submissions\SubmitMeetingBriefTool;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;

/**
 * Writes a Meeting Prep brief from the meeting and what the read-only
 * research found: a short summary and a document of up to four sections.
 */
#[MaxSteps(1)]
class MeetingBriefAgent implements Agent, HasStructuredOutput, HasTools
{
    use HasGivenInstructions, Promptable, SubmitsStructuredOutput;

    protected function submissionTool(): Tool
    {
        return new SubmitMeetingBriefTool;
    }
}
