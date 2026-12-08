<?php

namespace App\Ai\Tools\Submissions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * How `BriefingWriterAgent` hands back its result (see `SubmitsStructuredOutput`).
 */
class SubmitBriefingTool implements Tool
{
    public const NAME = 'submit_briefing';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits the briefing.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'catch_up' => $schema->string()->required(),
            'situations' => $schema->array()->items($schema->object(fn (JsonSchema $schema): array => [
                'title' => $schema->string()->required(),
                'summary' => $schema->string()->required(),
                'next_step' => $schema->string(),
                'sources' => $schema->array()->items($schema->string()),
                'steps' => $schema->array()->items($schema->string()),
            ]))->required(),
        ];
    }
}
