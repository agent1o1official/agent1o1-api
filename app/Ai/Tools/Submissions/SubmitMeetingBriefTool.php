<?php

namespace App\Ai\Tools\Submissions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * How `MeetingBriefAgent` hands back its result (see `SubmitsStructuredOutput`).
 */
class SubmitMeetingBriefTool implements Tool
{
    public const NAME = 'submit_meeting_brief';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits the meeting brief.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'document' => $schema->string()->required(),
        ];
    }
}
