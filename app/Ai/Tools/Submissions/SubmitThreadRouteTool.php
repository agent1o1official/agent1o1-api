<?php

namespace App\Ai\Tools\Submissions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * How `ThreadRouterAgent` hands back its result (see `SubmitsStructuredOutput`).
 */
class SubmitThreadRouteTool implements Tool
{
    public const NAME = 'submit_thread_route';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits whether the new message continues the last conversation.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'continues' => $schema->boolean()->required(),
        ];
    }
}
