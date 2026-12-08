<?php

namespace App\Ai\Tools\Submissions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * How `ReplyDrafterAgent` hands back its result (see `SubmitsStructuredOutput`).
 */
class SubmitReplyDraftTool implements Tool
{
    public const NAME = 'submit_reply_draft';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits the drafted reply, or that none should be sent.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'should_reply' => $schema->boolean()->required(),
            'confident' => $schema->boolean()->required(),
            'body' => $schema->string()->required(),
        ];
    }
}
