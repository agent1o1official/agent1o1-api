<?php

namespace App\Ai\Tools\Submissions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * How `StyleLearnerAgent` hands back its result (see `SubmitsStructuredOutput`).
 */
class SubmitStyleChangeTool implements Tool
{
    public const NAME = 'submit_style_change';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits whether the feedback changes the style notes, and the updated notes.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'change' => $schema->boolean()->required(),
            'kind' => $schema->string()->enum(['tone', 'design', 'none'])->required(),
            'notes' => $schema->string()->required(),
            'reason' => $schema->string()->required(),
        ];
    }
}
